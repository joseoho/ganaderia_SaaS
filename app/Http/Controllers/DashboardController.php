<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Notificacion;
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
        ));
    }
}
