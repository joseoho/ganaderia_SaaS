<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Services\ResumenMonetario;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Libro único de ingresos y egresos.
 *
 * Compras, ventas, gastos y arrime llegan aquí solos (por observadores). Además
 * el administrador puede cargar un movimiento a mano para lo que no pasa por esa
 * pantalla: un pago de un crédito, una devolución, un ajuste.
 *
 * Todos los totales se muestran en dólares, que es la moneda base.
 */
class MovimientoController extends Controller
{
    public function index(Request $request): View
    {
        $movimientos = Movimiento::query()
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->input('tipo')))
            ->when($request->filled('origen'), fn ($q) => $q->where('origen', $request->input('origen')))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $texto = '%'.$request->input('search').'%';
                $q->where(fn ($sub) => $sub->where('contraparte', 'like', $texto)
                    ->orWhere('descripcion', 'like', $texto)
                    ->orWhere('categoria', 'like', $texto));
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Los totales se calculan sobre el mismo filtro, no solo sobre la página.
        $base = Movimiento::query()
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->input('tipo')))
            ->when($request->filled('origen'), fn ($q) => $q->where('origen', $request->input('origen')))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')));

        $resumen = app(ResumenMonetario::class);

        $totalesIngresos = $resumen->de((clone $base)->where('tipo', Movimiento::INGRESO)->get(['monto_usd', 'fecha']));
        $totalesEgresos = $resumen->de((clone $base)->where('tipo', Movimiento::EGRESO)->get(['monto_usd', 'fecha']));

        $ingresos = $totalesIngresos['usd'];
        $egresos = $totalesEgresos['usd'];

        $totalesNeto = [
            'usd' => round($ingresos - $egresos, 2),
            'ves' => round($totalesIngresos['ves'] - $totalesEgresos['ves'], 2),
            'cop' => round($totalesIngresos['cop'] - $totalesEgresos['cop'], 2),
        ];

        return view('movimientos.index', [
            'movimientos' => $movimientos,
            'tipos' => Movimiento::TIPOS,
            'origenes' => Movimiento::ORIGENES,
            'monedas' => Moneda::MONEDAS,
            'ingresos' => $ingresos,
            'egresos' => $egresos,
            'neto' => round($ingresos - $egresos, 2),
            'totalesIngresos' => $totalesIngresos,
            'totalesEgresos' => $totalesEgresos,
            'totalesNeto' => $totalesNeto,
        ]);
    }

    /** Movimiento cargado a mano (solo administrador). */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Movimiento::TIPOS))],
            'categoria' => ['required', 'string', 'max:60'],
            'contraparte' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'moneda' => ['required', Rule::in(array_keys(Moneda::MONEDAS))],
            'monto' => ['required', 'numeric', 'min:0.01'],
        ]);

        $campos = Moneda::campos((float) $datos['monto'], $datos['moneda'], $datos['fecha']);

        if ($campos['monto_usd'] === null) {
            return back()->withInput()->withErrors([
                'moneda' => 'No hay tasa cargada para esa moneda y fecha. Carga la tasa en Tasas de cambio.',
            ]);
        }

        Movimiento::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'tipo' => $datos['tipo'],
            'categoria' => $datos['categoria'],
            'contraparte' => $datos['contraparte'] ?? null,
            'descripcion' => $datos['descripcion'] ?? null,
            'fecha' => $datos['fecha'],
            'moneda' => $campos['moneda'],
            'tasa' => $campos['tasa'],
            'monto' => $datos['monto'],
            'monto_usd' => $campos['monto_usd'],
            'origen' => 'manual',
            'origen_id' => null,
        ]);

        return back()->with('success', 'Movimiento registrado.');
    }

    /** Solo se borran los cargados a mano: los demás viven en su pantalla. */
    public function destroy(Movimiento $movimiento): RedirectResponse
    {
        abort_unless((int) $movimiento->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        if (! $movimiento->esManual()) {
            return back()->with('warning', 'Ese movimiento viene de una compra, venta o gasto: se elimina desde su pantalla.');
        }

        $movimiento->delete();

        return back()->with('success', 'Movimiento eliminado.');
    }
}
