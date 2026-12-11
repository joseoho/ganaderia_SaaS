<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduccionCarneRequest;
use App\Http\Requests\UpdateProduccionCarneRequest;
use App\Models\Animal;
use App\Models\Lote;
use App\Models\ProduccionCarne;
use App\Services\RecalcularPesajes;
use App\Support\CatalogoAnimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Producción de carne: pesajes por animal.
 *
 * Toda la cadena de pesajes (peso anterior y ganancia diaria) la recalcula
 * `RecalcularPesajes` después de crear, editar o borrar, así el historial queda
 * coherente aunque se cargue atrasado o se corrija un pesaje intermedio.
 */
class ProduccionCarneController extends Controller
{
    public function __construct(private readonly RecalcularPesajes $recalcular) {}

    public function index(Request $request)
    {
        $producciones = ProduccionCarne::query()
            ->with('animal:id,codigo_interno,lote_id')
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('animal', fn ($a) => $a->where('codigo_interno', 'like', '%'.$request->search.'%'));
            })
            ->when($request->filled('lote'), function ($q) use ($request) {
                $q->whereHas('animal', fn ($a) => $a->where('lote_id', $request->integer('lote')));
            })
            ->when($request->filled('tipo_pesaje'), function ($q) use ($request) {
                $q->where('tipo_pesaje', $request->input('tipo_pesaje'));
            })
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('produccion_carne.index', [
            'producciones' => $producciones,
            'lotes' => Lote::query()->orderBy('nombre')->get(['id', 'nombre']),
            'tipos' => CatalogoAnimal::TIPOS_PESAJE,
        ]);
    }

    public function create()
    {
        $animales = Animal::query()
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno']);

        return view('produccion_carne.create', [
            'animales' => $animales,
            'tipos' => CatalogoAnimal::TIPOS_PESAJE,
        ]);
    }

    public function store(StoreProduccionCarneRequest $request)
    {
        $datos = $request->validated();

        $duplicado = ProduccionCarne::query()
            ->where('animal_id', $datos['animal_id'])
            ->whereDate('fecha', $datos['fecha'])
            ->exists();

        if ($duplicado) {
            return back()->withInput()->withErrors([
                'fecha' => 'Ese animal ya tiene un pesaje en esa fecha. Edita el existente en vez de duplicarlo.',
            ]);
        }

        $pesaje = ProduccionCarne::create([
            'inquilino_id' => Auth::user()->inquilino_id,
            'animal_id' => $datos['animal_id'],
            'fecha' => $datos['fecha'],
            'tipo_pesaje' => $datos['tipo_pesaje'] ?? 'mensual',
            'peso' => $datos['peso'],
            'peso_anterior' => null,
            'ganancia_diaria' => null,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        // La cadena completa se rearma: no importa si el pesaje es nuevo o va en
        // medio de los que ya estaban.
        $this->recalcular->delAnimal($pesaje->animal);

        return redirect()
            ->route('produccion.index')
            ->with('success', 'Pesaje guardado y ganancia recalculada.');
    }

    public function show(ProduccionCarne $produccion)
    {
        abort_unless((int) $produccion->inquilino_id === (int) Auth::user()->inquilino_id, 403);

        $animal = $produccion->animal;

        $historial = ProduccionCarne::query()
            ->where('animal_id', $produccion->animal_id)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $resumen = $this->recalcular->resumen($historial);

        $alerta = null;
        $gdp = $produccion->ganancia_diaria !== null ? (float) $produccion->ganancia_diaria : null;

        if ($gdp !== null && $gdp < 0) {
            $alerta = 'Atención: este animal perdió peso entre este pesaje y el anterior.';
        } elseif ($gdp !== null && $gdp < 0.2) {
            $alerta = 'Advertencia: la ganancia diaria es muy baja ('.number_format($gdp, 2).' kg/día).';
        }

        return view('produccion_carne.show', [
            'produccion' => $produccion,
            'animal' => $animal,
            'historial' => $historial,
            'resumen' => $resumen,
            'alerta_baja' => $alerta,
        ]);
    }

    public function edit(ProduccionCarne $produccion)
    {
        abort_unless((int) $produccion->inquilino_id === (int) Auth::user()->inquilino_id, 403);

        $animales = Animal::query()
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno']);

        return view('produccion_carne.edit', [
            'produccion' => $produccion,
            'animales' => $animales,
            'tipos' => CatalogoAnimal::TIPOS_PESAJE,
        ]);
    }

    public function update(UpdateProduccionCarneRequest $request, ProduccionCarne $produccion)
    {
        $animalAnterior = $produccion->animal_id;

        $datos = $request->validated();

        $duplicado = ProduccionCarne::query()
            ->where('animal_id', $datos['animal_id'])
            ->whereDate('fecha', $datos['fecha'])
            ->whereKeyNot($produccion->id)
            ->exists();

        if ($duplicado) {
            return back()->withInput()->withErrors([
                'fecha' => 'Ese animal ya tiene otro pesaje en esa fecha.',
            ]);
        }

        $produccion->update([
            'animal_id' => $datos['animal_id'],
            'fecha' => $datos['fecha'],
            'tipo_pesaje' => $datos['tipo_pesaje'] ?? 'mensual',
            'peso' => $datos['peso'],
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        // Si cambió de animal, se rearman las dos cadenas.
        $this->recalcular->delAnimal($produccion->animal);

        if ((int) $animalAnterior !== (int) $produccion->animal_id) {
            $anterior = Animal::query()->find($animalAnterior);

            if ($anterior !== null) {
                $this->recalcular->delAnimal($anterior);
            }
        }

        return redirect()->route('produccion.index')->with('success', 'Pesaje actualizado y ganancia recalculada.');
    }

    public function destroy(ProduccionCarne $produccion)
    {
        abort_unless((int) $produccion->inquilino_id === (int) Auth::user()->inquilino_id, 403);

        $animal = $produccion->animal;
        $produccion->delete();

        // Sin el pesaje borrado, el siguiente debe compararse contra el que
        // queda atrás, no contra el que ya no existe.
        if ($animal !== null) {
            $this->recalcular->delAnimal($animal);
        }

        return redirect()->route('produccion.index')->with('success', 'Pesaje eliminado y ganancia recalculada.');
    }
}
