<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Support\CatalogoAnimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lotes de animales: vacas de ordeño, escotero, vaquera, levante, descarte.
 *
 * Es como se maneja una finca de verdad: por grupos. El lote agrupa para los
 * informes y el manejo; cada animal conserva su ficha.
 */
class LoteController extends Controller
{
    public function index(): View
    {
        return view('lotes.index', [
            'lotes' => Lote::query()
                ->withCount('animales')
                ->orderBy('nombre')
                ->get(),
            'tipos' => CatalogoAnimal::TIPOS_LOTE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        Lote::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'nombre' => $datos['nombre'],
            'tipo' => $datos['tipo'],
            'notas' => $datos['notas'] ?? null,
        ]);

        return back()->with('success', 'Lote creado: '.$datos['nombre'].'.');
    }

    public function update(Request $request, Lote $lote): RedirectResponse
    {
        $this->asegurarDeMiFinca($lote);
        $datos = $this->validar($request, $lote);

        $lote->update([
            'nombre' => $datos['nombre'],
            'tipo' => $datos['tipo'],
            'notas' => $datos['notas'] ?? null,
        ]);

        return back()->with('success', 'Lote actualizado.');
    }

    public function destroy(Lote $lote): RedirectResponse
    {
        $this->asegurarDeMiFinca($lote);

        // Los animales no se borran: quedan sin lote.
        $lote->animales()->update(['lote_id' => null]);
        $lote->delete();

        return back()->with('success', 'Lote eliminado. Sus animales quedaron sin lote.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?Lote $lote = null): array
    {
        $inquilino = Auth::user()->inquilino_id;

        return $request->validate([
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('lotes', 'nombre')->where('inquilino_id', $inquilino)->ignore($lote?->id),
            ],
            'tipo' => ['required', Rule::in(CatalogoAnimal::claves(CatalogoAnimal::TIPOS_LOTE))],
            'notas' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.unique' => 'Ya existe un lote con ese nombre en la finca.',
        ]);
    }

    private function asegurarDeMiFinca(Lote $lote): void
    {
        abort_unless((int) $lote->inquilino_id === (int) Auth::user()->inquilino_id, 404);
    }
}
