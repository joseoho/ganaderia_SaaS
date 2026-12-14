<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompraController extends Controller
{
    public function index(Request $request)
    {
        $query = Compra::where('inquilino_id', Auth::user()->inquilino_id);

        if ($request->filled('search')) {
            $query->where('proveedor', 'like', '%'.$request->search.'%')
                ->orWhere('descripcion', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        $compras = $query->orderBy('fecha', 'desc')->paginate(15)->withQueryString();

        return view('compras.index', compact('compras'));
    }

    public function create()
    {
        return view('compras.create');
    }

    public function store(Request $request)
    {
        $request->validate(['moneda' => 'nullable|string|size:3']);

        // $request->validate([
        //     'fecha' => $request->fecha,
        //     'proveedor' => $request->proveedor,
        //     'descripcion' => $request->descripcion,
        //     'monto_total' => $request->monto,
        // ]);

        Compra::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'fecha' => $request->fecha,
            'proveedor' => $request->proveedor,
            'descripcion' => $request->descripcion,
            'monto_total' => $request->input('monto_total', $request->monto),
            ...\App\Support\Moneda::campos((float) $request->input('monto_total', $request->monto), $request->moneda, $request->fecha),
        ]);

        return redirect()->route('compras.index')->with('success', 'Compra registrada correctamente');
    }

    public function show(Compra $compra)
    {
        if ($compra->inquilino_id !== Auth::user()->inquilino_id) {
            abort(403, 'No autorizado');
        }

        return view('compras.show', compact('compra'));
    }

    public function edit(Compra $compra)
    {
        if ($compra->inquilino_id !== Auth::user()->inquilino_id) {
            abort(403, 'No autorizado');
        }

        return view('compras.edit', compact('compra'));
    }

    public function update(Request $request, Compra $compra)
    {
        if ($compra->inquilino_id !== Auth::user()->inquilino_id) {
            abort(403, 'No autorizado');
        }

        $datos = $request->validate([
            'fecha' => 'required|date',
            'proveedor' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'monto_total' => 'required|numeric',
            'moneda' => 'nullable|string|size:3',
        ]);

        // Si cambia la fecha o el monto, el monto en USD se recalcula con la
        // tasa de la nueva fecha: no puede quedar el de antes.
        $compra->update(array_merge($datos, \App\Support\Moneda::campos(
            (float) $datos['monto_total'],
            $datos['moneda'] ?? $compra->moneda,
            $datos['fecha'],
        )));

        return redirect()->route('compras.index')->with('success', 'Compra actualizada correctamente');
    }

    public function destroy(Compra $compra)
    {
        if ($compra->inquilino_id !== Auth::user()->inquilino_id) {
            abort(403, 'No autorizado');
        }

        $compra->delete();

        return redirect()->route('compras.index')->with('success', 'Compra eliminada');
    }
}
