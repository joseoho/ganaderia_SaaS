<?php

namespace App\Http\Controllers;

use App\Models\EntregaLeche;
use App\Models\ProduccionLeche;
use App\Models\ProduccionTanque;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Reporte de leche: producción del tanque, controles y arrime en un solo lugar.
 *
 * Responde las tres preguntas del dueño: cuánto se produjo, a cuánto salió el
 * litro y cuánto falta por cobrar. El dinero solo se muestra a quien tiene el
 * permiso `dinero.ver`; la producción la ve cualquiera con acceso a reportes.
 */
class ReporteLecheTanqueController extends Controller
{
    public function index(Request $request): View
    {
        $mes = $this->mesPedido($request);

        $desde = $mes->copy()->startOfMonth();
        $hasta = $mes->copy()->endOfMonth();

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
        $arrime = EntregaLeche::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get();

        $entregados = (float) $arrime->sum(fn (EntregaLeche $e): float => (float) $e->litros);
        $montoEntregado = (float) $arrime->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);
        $cobrado = (float) $arrime->where('estado', EntregaLeche::PAGADO)->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);
        $pendienteCobro = (float) $arrime->where('estado', EntregaLeche::PENDIENTE)->sum(fn (EntregaLeche $e): float => (float) $e->monto_total);

        // --- Últimos 6 meses -------------------------------------------------
        $serie = collect(range(5, 0))->map(function (int $atras) {
            $m = now()->startOfMonth()->subMonths($atras);
            $d = $m->copy()->startOfMonth();
            $h = $m->copy()->endOfMonth();

            return [
                'mes' => $m->format('Y-m'),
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
            'mes' => $mes,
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
            'cobrado' => $cobrado,
            'pendienteCobro' => $pendienteCobro,
            'precioPromedio' => $entregados > 0 ? $montoEntregado / $entregados : null,
            'serie' => $serie,
            'puedeVerDinero' => (bool) Auth::user()?->puede(\App\Enums\Permiso::DineroVer),
        ]);
    }

    /** Mes pedido en la URL (?mes=2026-11); por defecto, el actual. */
    private function mesPedido(Request $request): Carbon
    {
        if ($request->filled('mes')) {
            try {
                $pedido = Carbon::createFromFormat('Y-m', (string) $request->input('mes'));

                if ($pedido instanceof Carbon && $pedido->lessThanOrEqualTo(now()->startOfMonth())) {
                    return $pedido->startOfMonth();
                }
            } catch (\Throwable) {
                // Se usa el mes actual.
            }
        }

        return now()->startOfMonth();
    }
}
