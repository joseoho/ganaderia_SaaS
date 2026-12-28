<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\EntregaLeche;
use App\Models\Gastos;
use App\Models\InventarioInsumo;
use App\Models\Notificacion;
use App\Models\Palpado;
use App\Models\Parto;
use App\Models\Pastoreo;
use App\Models\Potrero;
use App\Models\ProduccionCarne;
use App\Models\ProduccionLeche;
use App\Models\ProduccionTanque;
use App\Models\RegistroVacuna;
use App\Models\Reproduccion;
use App\Models\Venta;
use App\Services\RecalcularPesajes;
use App\Services\ResumenMonetario;
use App\Support\Formato;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $inquilinoId = Auth::user()->inquilino_id;

        // Próximos partos (filtrado directo en BD)
        $partosProximos = Reproduccion::where('inquilino_id', $inquilinoId)
            ->whereIn('tipo', ['monta', 'inseminación'])
            ->whereRaw('DATE_ADD(fecha, INTERVAL 283 DAY) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)')
            ->get();

        // Totales
        $totalAnimales = Animal::where('inquilino_id', $inquilinoId)->count();
        // En las tres monedas: cada registro con la tasa de su propio dia.
        $resumen = app(ResumenMonetario::class);

        $totalesCompras = $resumen->de(Compra::where('inquilino_id', $inquilinoId)->get(['monto_usd', 'fecha']));
        $totalesVentas = $resumen->de(Venta::where('inquilino_id', $inquilinoId)->get(['monto_usd', 'fecha']));
        $totalesGastos = $resumen->de(Gastos::where('inquilino_id', $inquilinoId)->get(['monto_usd', 'fecha']));

        $totalCompras = $totalesCompras['usd'];
        $totalVentas = $totalesVentas['usd'];
        $totalGastos = $totalesGastos['usd'];

        $totalesBalance = [
            'usd' => round($totalesVentas['usd'] - $totalesCompras['usd'] - $totalesGastos['usd'], 2),
            'ves' => round($totalesVentas['ves'] - $totalesCompras['ves'] - $totalesGastos['ves'], 2),
            'cop' => round($totalesVentas['cop'] - $totalesCompras['cop'] - $totalesGastos['cop'], 2),
        ];
        $notificacionesPendientes = Notificacion::where('usuario_id', Auth::id())
            ->where('estado', 'pendiente')
            ->count();

        // Últimas actividades
        $ultimosGastos = Gastos::where('inquilino_id', $inquilinoId)
            ->orderBy('fecha', 'desc')
            ->take(5)
            ->get();

        $ultimasVentas = Venta::where('inquilino_id', $inquilinoId)
            ->orderBy('fecha', 'desc')
            ->take(5)
            ->get();

        // Totalizar leche y carne del mes
        $mesActual = now()->month;
        $anioActual = now()->year;

        $totalLecheMes = ProduccionLeche::where('inquilino_id', $inquilinoId)
            ->whereMonth('fecha', $mesActual)
            ->whereYear('fecha', $anioActual)
            ->sum('litros');

        // Ganancia de carne del mes = kilos ganados (ultimo peso menos primero),
        // no la suma de las ganancias diarias, que son velocidades.
        $pesajesMes = ProduccionCarne::where('inquilino_id', $inquilinoId)
            ->whereMonth('fecha', $mesActual)
            ->whereYear('fecha', $anioActual)
            ->get();

        $kgGanadosMes = 0.0;
        foreach ($pesajesMes->groupBy('animal_id') as $delAnimal) {
            $resumen = app(RecalcularPesajes::class)->resumen($delAnimal);
            $kgGanadosMes += $resumen['kg_ganados'];
        }

        $totalCarneMes = round($kgGanadosMes, 2);

        // ---------------------------------------------------------------
        // Bloque 1: HOY. Lo mismo que dice el resumen que se comparte por
        // WhatsApp, para que el dueño vea en el panel lo del dia.
        // ---------------------------------------------------------------
        $litrosHoy = (float) ProduccionTanque::whereDate('fecha', now()->toDateString())->sum('litros');
        $vacasOrdenadasHoy = (int) ProduccionTanque::whereDate('fecha', now()->toDateString())->sum('vacas_ordenadas');
        $litrosAyer = (float) ProduccionTanque::whereDate('fecha', now()->subDay()->toDateString())->sum('litros');

        $variacionHoy = $litrosAyer > 0
            ? round((($litrosHoy - $litrosAyer) / $litrosAyer) * 100, 1)
            : null;

        $pistaHoy = $variacionHoy === null
            ? ($litrosHoy > 0 ? 'Sin ordeño ayer' : 'Sin ordeño registrado hoy')
            : ($variacionHoy >= 0 ? '▲ ' : '▼ ')
                .number_format(abs($variacionHoy), 1, ',', '.').' % vs ayer';

        $litrosPorVaca = $vacasOrdenadasHoy > 0
            ? round($litrosHoy / $vacasOrdenadasHoy, 2)
            : null;

        $pendienteCobro = app(ResumenMonetario::class)->de(
            EntregaLeche::where('estado', EntregaLeche::PENDIENTE)->get(['monto_usd', 'fecha'])
        );
        $pendienteUsd = $pendienteCobro['usd'];

        $destetesPendientes = Parto::whereNull('fecha_destete')
            ->whereDate('fecha', '<=', now()->subDays(Parto::DIAS_PARA_DESTETE)->toDateString())
            ->count();

        // ---------------------------------------------------------------
        // Bloque 3: EL HATO. La foto del inventario vivo.
        // ---------------------------------------------------------------
        $animalesActivos = Animal::where('estado', 'activo')->count();
        $vacasOrdeno = Animal::where('estado', 'activo')->where('categoria', 'vaca_ordeno')->count();

        $potreros = Potrero::withCount([
            'animales as animales_dentro' => fn ($q) => $q->whereNull('fecha_salida'),
        ])->get(['id', 'tamano']);

        $hectareas = (float) $potreros->sum('tamano');
        $animalesEnPotreros = (int) $potreros->sum('animales_dentro');
        $cargaAnimal = $hectareas > 0 ? round($animalesEnPotreros / $hectareas, 2) : null;

        $palpados = Palpado::whereDate('fecha', '>=', now()->subDays(90)->toDateString())->get(['resultado']);
        $prenez = $palpados->count() > 0
            ? (int) round($palpados->where('resultado', 'prenada')->count() / $palpados->count() * 100)
            : null;

        // ---------------------------------------------------------------
        // Bloque 2: REQUIERE TU ATENCION. Mismas reglas que los avisos
        // programados, para que el panel y el correo digan lo mismo.
        // ---------------------------------------------------------------
        $atencion = [];

        $porSecar = Palpado::where('resultado', 'prenada')
            ->whereNotNull('fecha_probable_parto')
            ->whereDate('fecha_probable_parto', '>=', now()->toDateString())
            ->whereDate('fecha_probable_parto', '<=', now()->addDays(70)->toDateString())
            ->count();
        if ($porSecar > 0) {
            $atencion[] = [
                'tono' => 'warning',
                'icono' => 'hand-paper',
                'texto' => $porSecar.' vaca'.($porSecar === 1 ? '' : 's').' por dejar de ordeñar: ya tienen 7 meses de preñez.',
                'url' => route('palpados.index'),
            ];
        }

        $proximosPartos = Palpado::where('resultado', 'prenada')
            ->whereNotNull('fecha_probable_parto')
            ->whereBetween('fecha_probable_parto', [now()->toDateString(), now()->addDays(15)->toDateString()])
            ->with('animal:id,codigo_interno')
            ->orderBy('fecha_probable_parto')
            ->get();
        if ($proximosPartos->count() > 0) {
            $detalle = $proximosPartos->take(3)
                ->map(fn ($p) => ($p->animal->codigo_interno ?? '—').' · '.Formato::fechaHumana($p->fecha_probable_parto))
                ->implode(', ');
            $atencion[] = [
                'tono' => 'danger',
                'icono' => 'baby',
                'texto' => 'Parto'.($proximosPartos->count() === 1 ? '' : 's').' en los próximos 15 días: '.$detalle
                    .($proximosPartos->count() > 3 ? ' y '.($proximosPartos->count() - 3).' más' : ''),
                'url' => route('palpados.index'),
            ];
        }

        $vacunasPorVencer = RegistroVacuna::whereNotNull('proxima_dosis')
            ->whereDate('proxima_dosis', '<=', now()->addDays(7)->toDateString())
            ->with('animal:id,codigo_interno')
            ->orderBy('proxima_dosis')
            ->get();
        if ($vacunasPorVencer->count() > 0) {
            $detalle = $vacunasPorVencer->take(3)
                ->map(fn ($v) => ($v->animal->codigo_interno ?? '—').' · '.$v->nombre.' · '.Formato::fechaHumana($v->proxima_dosis))
                ->implode(', ');
            $atencion[] = [
                'tono' => 'warning',
                'icono' => 'syringe',
                'texto' => 'Vacuna'.($vacunasPorVencer->count() === 1 ? '' : 's').' por vencer o vencida'.($vacunasPorVencer->count() === 1 ? '' : 's').': '.$detalle
                    .($vacunasPorVencer->count() > 3 ? ' y '.($vacunasPorVencer->count() - 3).' más' : ''),
                'url' => route('registro_vacunas.index'),
            ];
        }

        $stockBajo = InventarioInsumo::whereColumn('cantidad', '<=', 'minimo')->count();
        if ($stockBajo > 0) {
            $atencion[] = [
                'tono' => 'warning',
                'icono' => 'boxes-stacked',
                'texto' => $stockBajo.' insumo'.($stockBajo === 1 ? '' : 's').' con stock bajo.',
                'url' => route('inventario.index'),
            ];
        }

        $pastoreosAbiertos = Pastoreo::whereNull('fecha_cierre')->count();
        if ($pastoreosAbiertos > 0) {
            $atencion[] = [
                'tono' => 'info',
                'icono' => 'handshake',
                'texto' => $pastoreosAbiertos.' negocio'.($pastoreosAbiertos === 1 ? '' : 's').' de ganado por pastoreo abierto'.($pastoreosAbiertos === 1 ? '' : 's').'.',
                'url' => route('pastoreos.index'),
            ];
        }

        if ($notificacionesPendientes > 0) {
            $atencion[] = [
                'tono' => 'info',
                'icono' => 'bell',
                'texto' => $notificacionesPendientes.' notificación'.($notificacionesPendientes === 1 ? '' : 'es').' pendiente'.($notificacionesPendientes === 1 ? '' : 's').'.',
                'url' => route('notificaciones.index'),
            ];
        }

        // ---------------------------------------------------------------
        // Bloque 4: DINERO DEL MES, con comparacion contra el mes anterior.
        // Cada registro sigue usando la tasa de su propia fecha.
        // ---------------------------------------------------------------
        $monetario = app(ResumenMonetario::class);

        $inicioMes = now()->startOfMonth()->toDateString();
        $finMes = now()->endOfMonth()->toDateString();
        $inicioMesAnterior = now()->startOfMonth()->subMonth()->toDateString();
        $finMesAnterior = now()->startOfMonth()->subDay()->toDateString();

        $mesCompras = $monetario->de(Compra::whereBetween('fecha', [$inicioMes, $finMes])->get(['monto_usd', 'fecha']));
        $mesVentas = $monetario->de(Venta::whereBetween('fecha', [$inicioMes, $finMes])->get(['monto_usd', 'fecha']));
        $mesGastos = $monetario->de(Gastos::whereBetween('fecha', [$inicioMes, $finMes])->get(['monto_usd', 'fecha']));

        $mesBalance = [
            'usd' => round($mesVentas['usd'] - $mesCompras['usd'] - $mesGastos['usd'], 2),
            'ves' => round($mesVentas['ves'] - $mesCompras['ves'] - $mesGastos['ves'], 2),
            'cop' => round($mesVentas['cop'] - $mesCompras['cop'] - $mesGastos['cop'], 2),
        ];

        $comprasAnterior = $monetario->de(Compra::whereBetween('fecha', [$inicioMesAnterior, $finMesAnterior])->get(['monto_usd', 'fecha']))['usd'];
        $ventasAnterior = $monetario->de(Venta::whereBetween('fecha', [$inicioMesAnterior, $finMesAnterior])->get(['monto_usd', 'fecha']))['usd'];
        $gastosAnterior = $monetario->de(Gastos::whereBetween('fecha', [$inicioMesAnterior, $finMesAnterior])->get(['monto_usd', 'fecha']))['usd'];

        $pistaVariacion = static function (float $actual, float $anterior): string {
            if ($anterior <= 0) {
                return 'Sin datos del mes anterior';
            }

            $pct = round((($actual - $anterior) / $anterior) * 100, 1);

            return ($pct >= 0 ? '▲ ' : '▼ ').number_format(abs($pct), 1, ',', '.').' % vs mes anterior';
        };

        $pistaComprasMes = $pistaVariacion($mesCompras['usd'], $comprasAnterior);
        $pistaVentasMes = $pistaVariacion($mesVentas['usd'], $ventasAnterior);
        $pistaGastosMes = $pistaVariacion($mesGastos['usd'], $gastosAnterior);
        $pistaBalanceMes = $pistaVariacion($mesBalance['usd'], $ventasAnterior - $comprasAnterior - $gastosAnterior);

        // ---------------------------------------------------------------
        // Bloque 5: ULTIMOS MOVIMIENTOS (compras, ventas y gastos juntos).
        // ---------------------------------------------------------------
        $movimientos = collect()
            ->concat(Compra::orderBy('fecha', 'desc')->take(5)->get()->map(fn ($c) => [
                'tipo' => 'Compra',
                'tono' => 'primary',
                'fecha' => $c->fecha,
                'detalle' => $c->proveedor,
                'moneda' => $c->moneda ?? 'USD',
                'monto' => (float) $c->monto_total,
                'usd' => (float) ($c->monto_usd ?? $c->monto_total),
                'url' => route('compras.show', $c->id),
            ]))
            ->concat(Venta::orderBy('fecha', 'desc')->take(5)->get()->map(fn ($v) => [
                'tipo' => 'Venta',
                'tono' => 'success',
                'fecha' => $v->fecha,
                'detalle' => $v->cliente,
                'moneda' => $v->moneda ?? 'USD',
                'monto' => (float) $v->monto_total,
                'usd' => (float) ($v->monto_usd ?? $v->monto_total),
                'url' => route('ventas.show', $v->id),
            ]))
            ->concat(Gastos::orderBy('fecha', 'desc')->take(5)->get()->map(fn ($g) => [
                'tipo' => 'Gasto',
                'tono' => 'warning',
                'fecha' => $g->fecha,
                'detalle' => $g->categoria,
                'moneda' => $g->moneda ?? 'USD',
                'monto' => (float) $g->monto,
                'usd' => (float) ($g->monto_usd ?? $g->monto),
                'url' => route('gastos.show', $g->id),
            ]))
            ->sortByDesc(fn ($m) => Carbon::parse($m['fecha'])->toDateString())
            ->take(8)
            ->values();

        return view('dashboard.index', compact(
            'totalAnimales',
            'totalCompras',
            'totalVentas',
            'totalGastos',
            'notificacionesPendientes',
            'ultimosGastos',
            'ultimasVentas',
            'partosProximos',
            'totalLecheMes',
            'totalCarneMes', 'totalesCompras', 'totalesVentas', 'totalesGastos', 'totalesBalance',
            'litrosHoy', 'vacasOrdenadasHoy', 'pistaHoy', 'litrosPorVaca',
            'pendienteCobro', 'pendienteUsd', 'destetesPendientes',
            'animalesActivos', 'vacasOrdeno', 'cargaAnimal', 'prenez', 'atencion',
            'mesCompras', 'mesVentas', 'mesGastos', 'mesBalance',
            'pistaComprasMes', 'pistaVentasMes', 'pistaGastosMes', 'pistaBalanceMes',
            'movimientos',
        ));
    }
}
