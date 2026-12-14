<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\EntregaLeche;
use App\Models\Gastos;
use App\Models\Notificacion;
use App\Models\Palpado;
use App\Models\Parto;
use App\Models\Potrero;
use App\Models\ProduccionTanque;
use App\Models\Reproduccion;
use App\Models\Venta;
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
        $resumen = app(\App\Services\ResumenMonetario::class);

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

        $totalLecheMes = \App\Models\ProduccionLeche::where('inquilino_id', $inquilinoId)
            ->whereMonth('fecha', $mesActual)
            ->whereYear('fecha', $anioActual)
            ->sum('litros');

        // Ganancia de carne del mes = kilos ganados (ultimo peso menos primero),
        // no la suma de las ganancias diarias, que son velocidades.
        $pesajesMes = \App\Models\ProduccionCarne::where('inquilino_id', $inquilinoId)
            ->whereMonth('fecha', $mesActual)
            ->whereYear('fecha', $anioActual)
            ->get();

        $kgGanadosMes = 0.0;
        foreach ($pesajesMes->groupBy('animal_id') as $delAnimal) {
            $resumen = app(\App\Services\RecalcularPesajes::class)->resumen($delAnimal);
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

        $pendienteCobro = app(\App\Services\ResumenMonetario::class)->de(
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
            'animalesActivos', 'vacasOrdeno', 'cargaAnimal', 'prenez',
        ));
    }
}
