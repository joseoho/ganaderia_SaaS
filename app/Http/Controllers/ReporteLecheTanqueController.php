<?php

namespace App\Http\Controllers;

use App\Enums\Permiso;
use App\Models\EntregaLeche;
use App\Models\ProduccionLeche;
use App\Models\ProduccionTanque;
use App\Services\ResumenMonetario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Reporte de leche: producción del tanque, controles y arrime en un solo lugar.
 *
 * Es un reporte, no el día a día: el ordeño se anota en su pantalla y aquí se
 * consulta por período. Filtros pensados para el propietario: rango de fechas
 * (por defecto el mes en curso), empresa que compra y solo lo pendiente de
 * cobro. El dinero solo se muestra con el permiso `dinero.ver`.
 */
class ReporteLecheTanqueController extends Controller
{
    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);

        $cliente = trim((string) $request->input('cliente', ''));
        $soloPendientes = $request->boolean('solo_pendientes');

        // --- Producción del tanque ------------------------------------------
        $tanque = ProduccionTanque::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('fecha')
            ->get();

        $litros = (float) $tanque->sum(fn (ProduccionTanque $t): float => (float) $t->litros);
        $autoconsumo = (float) $tanque->sum(fn (ProduccionTanque $t): float => (float) $t->litros_autoconsumo);
        $vacas = (int) $tanque->sum(fn (ProduccionTanque $t): int => (int) $t->vacas_ordenadas);
        $dias = $tanque->map(fn (ProduccionTanque $t): string => $t->fecha->toDateString())->unique()->count();

        $porDia = $tanque
            ->groupBy(fn (ProduccionTanque $t): string => $t->fecha->toDateString())
            ->map(fn ($delDia, string $dia): array => [
                'dia' => $dia,
                'litros' => (float) $delDia->sum(fn (ProduccionTanque $t): float => (float) $t->litros),
                'manana' => (float) $delDia->where('turno', 'manana')->sum(fn (ProduccionTanque $t): float => (float) $t->litros),
                'tarde' => (float) $delDia->where('turno', 'tarde')->sum(fn (ProduccionTanque $t): float => (float) $t->litros),
                'vacas' => (int) $delDia->sum(fn (ProduccionTanque $t): int => (int) $t->vacas_ordenadas),
            ])
            ->sortKeysDesc()
            ->values();

        // --- Controles lecheros ---------------------------------------------
        $controles = ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get();

        $diasControl = $controles->map(fn (ProduccionLeche $c): string => Carbon::parse($c->fecha)->toDateString())->unique()->count();

        // --- Arrime ----------------------------------------------------------
        // El total del período (todas las entregas) sirve para el balance; los
        // filtros de empresa y «solo pendientes» se aplican a la lista de abajo.
        $arrimeDelPeriodo = EntregaLeche::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get();

        $entregados = (float) $arrimeDelPeriodo->sum(fn (EntregaLeche $e): float => (float) $e->litros);
        $montoEntregado = (float) $arrimeDelPeriodo->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);
        $cobrado = (float) $arrimeDelPeriodo->where('estado', EntregaLeche::PAGADO)->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);
        $pendienteCobro = (float) $arrimeDelPeriodo->where('estado', EntregaLeche::PENDIENTE)->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);

        $entregas = EntregaLeche::query()
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->when($cliente !== '', fn ($q) => $q->where('cliente', $cliente))
            ->when($soloPendientes, fn ($q) => $q->where('estado', EntregaLeche::PENDIENTE))
            ->orderByDesc('fecha')
            ->limit(100)
            ->get();

        // --- Últimos 6 meses (hasta el mes consultado) -----------------------
        $serie = collect(range(5, 0))->map(function (int $atras) use ($hasta) {
            $m = $hasta->copy()->startOfMonth()->subMonths($atras);
            $d = $m->copy()->startOfMonth();
            $h = $m->copy()->endOfMonth();

            return [
                'etiqueta' => $m->locale('es')->translatedFormat('M Y'),
                'litros' => (float) ProduccionTanque::query()
                    ->whereBetween('fecha', [$d->toDateString(), $h->toDateString()])
                    ->sum('litros'),
                'entregados' => (float) EntregaLeche::query()
                    ->whereBetween('fecha', [$d->toDateString(), $h->toDateString()])
                    ->sum('litros'),
                'cobrado' => (float) EntregaLeche::query()
                    ->whereBetween('fecha', [$d->toDateString(), $h->toDateString()])
                    ->where('estado', EntregaLeche::PAGADO)
                    ->sum('monto_total'),
            ];
        });

        return view('reportes.leche-tanque', [
            'desde' => $desde,
            'hasta' => $hasta,
            'cliente' => $cliente,
            'soloPendientes' => $soloPendientes,
            'clientes' => EntregaLeche::query()->distinct()->orderBy('cliente')->pluck('cliente'),
            'litros' => $litros,
            'autoconsumo' => $autoconsumo,
            'disponibles' => $litros - $autoconsumo,
            'vacas' => $vacas,
            'diasConOrdeo' => $dias,
            'porDia' => $porDia,
            'diasControl' => $diasControl,
            'controles' => $controles->count(),
            'promedioControl' => $controles->count() > 0 ? (float) $controles->sum('litros') / $controles->count() : null,
            'entregados' => $entregados,
            'montoEntregado' => $montoEntregado,
            'totalesCobrado' => app(ResumenMonetario::class)->de($arrimeDelPeriodo->where('estado', EntregaLeche::PAGADO)->values()),
            'totalesPendiente' => app(ResumenMonetario::class)->de($arrimeDelPeriodo->where('estado', EntregaLeche::PENDIENTE)->values()),
            'cobrado' => $cobrado,
            'pendienteCobro' => $pendienteCobro,
            'precioPromedio' => $entregados > 0 ? $montoEntregado / $entregados : null,
            'entregas' => $entregas,
            'serie' => $serie,
            'puedeVerDinero' => (bool) Auth::user()?->puede(Permiso::DineroVer),
        ]);
    }

    /**
     * Período a consultar. Por defecto el mes en curso.
     *
     * Acepta desde/hasta (lo normal) y también ?mes=Y-m por compatibilidad.
     * Cualquier fecha inválida, invertida o futura se corrige en vez de romper.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rango(Request $request): array
    {
        $hoy = now();
        $desde = $hoy->copy()->startOfMonth();
        $hasta = $hoy->copy()->endOfDay();

        $pedido = trim((string) $request->input('desde', ''));
        $pedidoHasta = trim((string) $request->input('hasta', ''));

        if ($pedido === '' && $request->filled('mes')) {
            try {
                $m = Carbon::createFromFormat('Y-m', (string) $request->input('mes'));

                if ($m instanceof Carbon) {
                    return [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()->endOfDay()];
                }
            } catch (\Throwable) {
                return [$desde, $hasta];
            }
        }

        if ($pedido !== '') {
            try {
                $desde = Carbon::parse($pedido)->startOfDay();
            } catch (\Throwable) {
                // Se queda con el inicio de mes.
            }
        }

        if ($pedidoHasta !== '') {
            try {
                $hasta = Carbon::parse($pedidoHasta)->endOfDay();
            } catch (\Throwable) {
                // Se queda con hoy.
            }
        }

        if ($desde->greaterThan($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        if ($hasta->isAfter($hoy)) {
            $hasta = $hoy->copy()->endOfDay();
        }

        return [$desde, $hasta];
    }
}
