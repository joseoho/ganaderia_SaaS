<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Palpado;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Palpados: el control reproductivo real de la finca.
 *
 * Cada 2 o 3 meses el veterinario palpa y se anota: preñada o vacía, meses de
 * preñez y fecha probable de parto (calculada, no escrita a mano). De ahí salen
 * los avisos de destete y de dejar de ordeñar.
 */
class PalpadoController extends Controller
{
    public function index(): View
    {
        return view('reproduccion.palpados', [
            'palpados' => Palpado::query()
                ->with('animal:id,codigo_interno')
                ->orderByDesc('fecha')
                ->limit(100)
                ->get(),
            'animales' => $this->animalesHembras(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'animal_id' => [
                'required',
                Rule::exists('animales', 'id')->where('inquilino_id', Auth::user()->inquilino_id),
            ],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'resultado' => ['required', Rule::in(['prenada', 'vacia'])],
            'meses_prenez' => ['nullable', 'integer', 'min:0', 'max:9', 'required_if:resultado,prenada'],
            'veterinario' => ['nullable', 'string', 'max:80'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'meses_prenez.required_if' => 'Si está preñada, indica los meses de preñez para calcular la fecha de parto.',
            'animal_id.exists' => 'Ese animal no pertenece a tu ganadería.',
        ]);

        $fecha = Carbon::parse($datos['fecha']);

        Palpado::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'animal_id' => $datos['animal_id'],
            'fecha' => $fecha->toDateString(),
            'resultado' => $datos['resultado'],
            'meses_prenez' => $datos['resultado'] === 'prenada' ? ($datos['meses_prenez'] ?? null) : null,
            'fecha_probable_parto' => $datos['resultado'] === 'prenada'
                ? Palpado::calcularParto($fecha, (int) ($datos['meses_prenez'] ?? 0))?->toDateString()
                : null,
            'veterinario' => $datos['veterinario'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        return back()->with('success', 'Palpado registrado.'.($datos['resultado'] === 'prenada'
            ? ' La fecha probable de parto se calculó sola.'
            : ''));
    }

    public function destroy(Palpado $palpado): RedirectResponse
    {
        abort_unless((int) $palpado->inquilino_id === (int) Auth::user()->inquilino_id, 404);
        $palpado->delete();

        return back()->with('success', 'Palpado eliminado.');
    }

    /** @return Collection<int, Animal> */
    private function animalesHembras()
    {
        return Animal::query()
            ->where('sexo', 'H')
            ->where('estado', 'activo')
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno']);
    }
}
