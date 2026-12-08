<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Parto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Partos y destete.
 *
 * Al registrar el parto se guardan los datos que el agrónomo pidió: fecha, cría,
 * sexo, peso al nacer. Si se escribe el código de la cría, el becerro se crea
 * como animal del hato (categoría ternero), con su fecha de nacimiento y peso,
 * para que entre al control de pesajes desde el primer día.
 */
class PartoController extends Controller
{
    public function index(): View
    {
        return view('reproduccion.partos', [
            'partos' => Parto::query()
                ->with('animal:id,codigo_interno')
                ->orderByDesc('fecha')
                ->limit(100)
                ->get(),
            'animales' => Animal::query()
                ->where('sexo', 'H')
                ->where('estado', 'activo')
                ->orderBy('codigo_interno')
                ->get(['id', 'codigo_interno']),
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
            'cria_codigo' => ['nullable', 'string', 'max:100'],
            'cria_sexo' => ['nullable', Rule::in(['M', 'H'])],
            'peso_nacimiento' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'animal_id.exists' => 'Ese animal no pertenece a tu ganadería.',
        ]);

        $inquilino = Auth::user()->inquilino_id;

        DB::transaction(function () use ($datos, $inquilino): void {
            Parto::create([
                'inquilino_id' => $inquilino,
                'animal_id' => $datos['animal_id'],
                'fecha' => $datos['fecha'],
                'cria_codigo' => $datos['cria_codigo'] ?? null,
                'cria_sexo' => $datos['cria_sexo'] ?? null,
                'peso_nacimiento' => $datos['peso_nacimiento'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            // El becerro entra al hato con su ficha y su peso al nacer.
            if (! empty($datos['cria_codigo'])) {
                $madre = Animal::query()->find($datos['animal_id']);

                Animal::create([
                    'inquilino_id' => $inquilino,
                    'lote_id' => $madre->lote_id,
                    'codigo_interno' => $datos['cria_codigo'],
                    'especie' => $madre->especie ?? 'bovino',
                    'categoria' => 'ternero',
                    'proposito' => $madre->proposito,
                    'raza' => $madre->raza ?? 'Otras',
                    'fecha_nacimiento' => $datos['fecha'],
                    'sexo' => $datos['cria_sexo'] ?? 'H',
                    'peso_entrada' => $datos['peso_nacimiento'] ?? null,
                    'estado' => 'activo',
                ]);
            }
        });

        return back()->with('success', 'Parto registrado.'.(! empty($datos['cria_codigo'])
            ? ' La cría quedó como animal del hato.'
            : ''));
    }

    /** Registra el destete y su peso. */
    public function destetar(Request $request, Parto $parto): RedirectResponse
    {
        abort_unless((int) $parto->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        $datos = $request->validate([
            'fecha_destete' => ['required', 'date', 'after_or_equal:'.$parto->fecha->toDateString()],
            'peso_destete' => ['nullable', 'numeric', 'min:1', 'max:400'],
        ]);

        $parto->update([
            'fecha_destete' => $datos['fecha_destete'],
            'peso_destete' => $datos['peso_destete'] ?? null,
        ]);

        return back()->with('success', 'Destete registrado.');
    }

    public function destroy(Parto $parto): RedirectResponse
    {
        abort_unless((int) $parto->inquilino_id === (int) Auth::user()->inquilino_id, 404);
        $parto->delete();

        return back()->with('success', 'Parto eliminado.');
    }
}
