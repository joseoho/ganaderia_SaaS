<?php

namespace App\Http\Controllers;

use App\Models\LaborPotrero;
use App\Models\Potrero;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Labores del potrero: fumigación, arreglo, fertilización y siembra.
 *
 * El agrónomo pidió fecha de fumigación y de arreglo; se guarda como historial
 * porque a un potrero se le hacen muchas labores y hay que saber cuándo, con qué
 * insumo y cuánto costó.
 */
class LaborPotreroController extends Controller
{
    public function store(Request $request, Potrero $potrero): RedirectResponse
    {
        abort_unless((int) $potrero->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(LaborPotrero::TIPOS))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'insumo' => ['nullable', 'string', 'max:120'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:500'],
        ]);

        LaborPotrero::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'potrero_id' => $potrero->id,
            'tipo' => $datos['tipo'],
            'fecha' => $datos['fecha'],
            'insumo' => $datos['insumo'] ?? null,
            'costo' => $datos['costo'] ?? null,
            'notas' => $datos['notas'] ?? null,
        ]);

        return back()->with('success', 'Labor registrada en '.$potrero->nombre.'.');
    }

    public function destroy(LaborPotrero $labor): RedirectResponse
    {
        abort_unless((int) $labor->inquilino_id === (int) Auth::user()->inquilino_id, 404);
        $labor->delete();

        return back()->with('success', 'Labor eliminada.');
    }
}
