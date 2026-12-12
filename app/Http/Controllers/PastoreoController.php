<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Pastoreo;
use App\Models\PastoreoAnimal;
use App\Services\LiquidarPastoreo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ganado por negocio («a partir pasto»).
 *
 * Se entrega el animal a un tercero que lo ceba; al cerrar se compara el peso de
 * entrega con el de salida y se reparte la ganancia. Mientras dura el negocio el
 * animal queda «en pastoreo» y no se vende.
 */
class PastoreoController extends Controller
{
    public function __construct(private readonly LiquidarPastoreo $liquidar) {}

    public function index(): View
    {
        $pastoreos = Pastoreo::query()
            ->withCount('animales')
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('pastoreos.index', [
            'pastoreos' => $pastoreos,
            'liquidaciones' => $pastoreos->mapWithKeys(fn (Pastoreo $p): array => [$p->id => $this->liquidar->calcular($p)]),
        ]);
    }

    public function create(): View
    {
        return view('pastoreos.create', [
            'animales' => $this->animalesDisponibles(),
            'modalidades' => Pastoreo::MODALIDADES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tercero' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'fecha_inicio' => ['required', 'date', 'before_or_equal:today'],
            'modalidad' => ['required', Rule::in(array_keys(Pastoreo::MODALIDADES))],
            'porcentaje_dueno' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'precio_kilo_servicio' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:255'],
            'elegidos' => ['required', 'array', 'min:1'],
            'elegidos.*' => ['required', Rule::exists('animales', 'id')->where('inquilino_id', Auth::user()->inquilino_id)],
            'pesos' => ['required', 'array'],
            'pesos.*' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'valores' => ['nullable', 'array'],
            'valores.*' => ['nullable', 'numeric', 'min:0'],
        ], [
            'elegidos.required' => 'Entrega al menos un animal.',
            'elegidos.*.exists' => 'Uno de los animales no pertenece a tu ganadería.',
            'porcentaje_dueno.max' => 'El porcentaje no puede pasar de 100.',
        ]);

        // Cada animal marcado necesita su peso de entrega.
        $filas = $this->armarFilas($datos, $request);

        if ($filas === null) {
            return back()->withInput()->withErrors([
                'pesos' => 'Cada animal marcado necesita su peso de entrega.',
            ]);
        }

        DB::transaction(function () use ($datos, $filas): void {
            $pastoreo = Pastoreo::create([
                'inquilino_id' => Auth::user()->inquilino_id,
                'tercero' => $datos['tercero'],
                'telefono' => $datos['telefono'] ?? null,
                'fecha_inicio' => $datos['fecha_inicio'],
                'modalidad' => $datos['modalidad'],
                'porcentaje_dueno' => $datos['porcentaje_dueno'] ?? 50,
                'precio_kilo_servicio' => $datos['precio_kilo_servicio'] ?? null,
                'estado' => Pastoreo::ABIERTO,
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($filas as $animalId => $fila) {
                PastoreoAnimal::create([
                    'inquilino_id' => Auth::user()->inquilino_id,
                    'pastoreo_id' => $pastoreo->id,
                    'animal_id' => $animalId,
                    'peso_inicial' => $fila['peso'],
                    'valor_inicial' => $fila['valor'],
                ]);

                // El animal sale de la finca pero no se vende.
                Animal::query()->whereKey($animalId)->update(['estado' => 'en_pastoreo']);
            }
        });

        return redirect()->route('pastoreos.index')->with('success', 'Negocio de pastoreo creado.');
    }

    public function show(Pastoreo $pastoreo): View
    {
        $this->autorizar($pastoreo);

        return view('pastoreos.show', [
            'pastoreo' => $pastoreo,
            'animales' => $pastoreo->animales()->with('animal:id,codigo_interno')->get(),
            'liquidacion' => $liquidacion = $this->liquidar->calcular($pastoreo),
            'totalesDueno' => \App\Support\Moneda::equivalentes((float) ($liquidacion['parte_dueno'] ?? 0), $pastoreo->fecha_cierre),
            'totalesTercero' => \App\Support\Moneda::equivalentes((float) ($liquidacion['parte_tercero'] ?? 0), $pastoreo->fecha_cierre),
            'disponibles' => $this->animalesDisponibles(),
            'resultados' => PastoreoAnimal::RESULTADOS,
        ]);
    }

    /** Suma animales a un negocio abierto. */
    public function agregarAnimales(Request $request, Pastoreo $pastoreo): RedirectResponse
    {
        $this->autorizar($pastoreo);

        if (! $pastoreo->estaAbierto()) {
            return back()->with('warning', 'El negocio está cerrado: no se le pueden agregar animales.');
        }

        $datos = $request->validate([
            'elegidos' => ['required', 'array', 'min:1'],
            'elegidos.*' => [
                'required',
                Rule::exists('animales', 'id')->where('inquilino_id', Auth::user()->inquilino_id),
                Rule::unique('pastoreo_animales', 'animal_id'),
            ],
            'pesos' => ['required', 'array'],
            'pesos.*' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'valores' => ['nullable', 'array'],
            'valores.*' => ['nullable', 'numeric', 'min:0'],
        ], [
            'elegidos.required' => 'Marca al menos un animal.',
            'elegidos.*.unique' => 'Ese animal ya está en un negocio de pastoreo.',
        ]);

        $filas = $this->armarFilas($datos, $request);

        if ($filas === null) {
            return back()->withInput()->withErrors(['pesos' => 'Cada animal marcado necesita su peso de entrega.']);
        }

        DB::transaction(function () use ($filas, $pastoreo): void {
            foreach ($filas as $animalId => $fila) {
                PastoreoAnimal::create([
                    'inquilino_id' => $pastoreo->inquilino_id,
                    'pastoreo_id' => $pastoreo->id,
                    'animal_id' => $animalId,
                    'peso_inicial' => $fila['peso'],
                    'valor_inicial' => $fila['valor'],
                ]);

                Animal::query()->whereKey($animalId)->update(['estado' => 'en_pastoreo']);
            }
        });

        return back()->with('success', 'Animales agregados al negocio.');
    }

    /** Registra la salida de un animal con su peso final. */
    public function salida(Request $request, PastoreoAnimal $pastoreoAnimal): RedirectResponse
    {
        abort_unless((int) $pastoreoAnimal->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        $datos = $request->validate([
            'peso_final' => ['required', 'numeric', 'min:1', 'max:2000'],
            'fecha_salida' => ['required', 'date', 'before_or_equal:today'],
            'resultado' => ['required', Rule::in(array_keys(PastoreoAnimal::RESULTADOS))],
        ]);

        $pastoreoAnimal->update([
            'peso_final' => $datos['peso_final'],
            'fecha_salida' => $datos['fecha_salida'],
            'resultado' => $datos['resultado'],
        ]);

        // Si vuelve a la finca queda activo; si se vendió, se marca vendido.
        Animal::query()->whereKey($pastoreoAnimal->animal_id)->update([
            'estado' => $datos['resultado'] === PastoreoAnimal::VENDIDO ? 'vendido' : 'activo',
            'fecha_salida' => $datos['fecha_salida'],
        ]);

        return back()->with('success', 'Salida registrada.');
    }

    /** Cierra el negocio con el precio de venta del kilo y calcula el reparto. */
    public function cerrar(Request $request, Pastoreo $pastoreo): RedirectResponse
    {
        $this->autorizar($pastoreo);

        if (! $pastoreo->estaAbierto()) {
            return back()->with('warning', 'Ese negocio ya estaba cerrado.');
        }

        $datos = $request->validate([
            'precio_kilo_cierre' => ['required', 'numeric', 'min:0.0001'],
            'fecha_cierre' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $liquidacion = $this->liquidar->calcular($pastoreo);

        $pastoreo->update([
            'precio_kilo_cierre' => $datos['precio_kilo_cierre'],
            'fecha_cierre' => $datos['fecha_cierre'],
            'estado' => Pastoreo::CERRADO,
        ]);

        return back()->with('success', sprintf(
            'Negocio cerrado: %s kg ganados, %s al dueño.',
            number_format($liquidacion['kilos_ganados'], 1, ',', '.'),
            $liquidacion['parte_dueno'] !== null ? number_format($liquidacion['parte_dueno'], 2, ',', '.') : '—'
        ));
    }

    public function destroy(Pastoreo $pastoreo): RedirectResponse
    {
        $this->autorizar($pastoreo);

        DB::transaction(function () use ($pastoreo): void {
            // Los animales vuelven a estar activos: el negocio no existió.
            foreach ($pastoreo->animales as $animal) {
                Animal::query()->whereKey($animal->animal_id)->update(['estado' => 'activo', 'fecha_salida' => null]);
            }

            $pastoreo->delete();
        });

        return redirect()->route('pastoreos.index')->with('success', 'Negocio eliminado y sus animales quedaron activos.');
    }

    /**
     * Arma las filas animal => peso/valor a partir de los checkboxes.
     *
     * @param  array<string, mixed>  $datos
     * @return array<int, array{peso: float, valor: float|null}>|null
     */
    private function armarFilas(array $datos, Request $request): ?array
    {
        $pesos = (array) $request->input('pesos', []);
        $valores = (array) $request->input('valores', []);
        $filas = [];

        foreach ($datos['elegidos'] as $animalId) {
            $peso = $pesos[$animalId] ?? null;

            if ($peso === null || $peso === '') {
                return null;
            }

            $valor = $valores[$animalId] ?? null;

            $filas[(int) $animalId] = [
                'peso' => (float) $peso,
                'valor' => $valor !== null && $valor !== '' ? (float) $valor : null,
            ];
        }

        return $filas;
    }

    private function autorizar(Pastoreo $pastoreo): void
    {
        abort_unless((int) $pastoreo->inquilino_id === (int) Auth::user()->inquilino_id, 404);
    }

    /** Animales que pueden entrar a un negocio: activos y libres. */
    private function animalesDisponibles()
    {
        $ocupados = PastoreoAnimal::query()
            ->whereHas('pastoreo', fn ($q) => $q->where('estado', Pastoreo::ABIERTO))
            ->pluck('animal_id');

        return Animal::query()
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->whereNotIn('id', $ocupados)
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno', 'peso_entrada', 'estado']);
    }
}
