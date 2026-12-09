<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Lote;
use App\Models\ProduccionLeche;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Control lechero: el pesaje por vaca, 2–4 veces al mes.
 *
 * Todas las vacas en ordeño el mismo día, un ordeño completo. Sirve para el
 * ranking, para detectar a la que baja y para decidir descartes. No se hace
 * todos los días: el día a día es el tanque.
 */
class ControlLecheroController extends Controller
{
    /** Lista de controles hechos y el ranking del último. */
    public function index(): View
    {
        // Fechas con control, de la mas reciente a la mas vieja. Se calculan los
        // totales por fecha con consultas simples para no depender de columnas
        // agregadas (que PHPStan no puede tipar).
        $fechas = ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->orderByDesc('fecha')
            ->pluck('fecha')
            ->map(fn ($fecha): string => Carbon::parse($fecha)->toDateString())
            ->unique()
            ->take(24)
            ->values();

        $controles = $fechas->map(function (string $dia): array {
            $delDia = ProduccionLeche::query()
                ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
                ->whereDate('fecha', $dia);

            return [
                'dia' => $dia,
                'vacas' => (clone $delDia)->count(),
                'litros' => (float) (clone $delDia)->sum('litros'),
            ];
        });

        $ultimo = $controles->first()['dia'] ?? null;

        return view('leche.control', [
            'controles' => $controles,
            'ultimo' => $ultimo,
            'ranking' => $ultimo !== null ? $this->ranking(Carbon::parse($ultimo)) : collect(),
            'vacasEnOrdeno' => $this->vacasEnOrdeno()->count(),
            'promedioUltimo' => $ultimo !== null
                ? (float) $controles->first()['litros'] / max(1, (int) $controles->first()['vacas'])
                : null,
        ]);
    }

    /** Formulario para pesar todas las vacas en ordeño en una fecha. */
    public function crear(Request $request): View
    {
        $fecha = $request->filled('fecha')
            ? Carbon::parse((string) $request->input('fecha'))->startOfDay()
            : now()->startOfDay();

        if ($fecha->isAfter(now()->startOfDay())) {
            $fecha = now()->startOfDay();
        }

        $vacas = $this->vacasEnOrdeno();

        // Si esa fecha ya tiene control, se precargan los litros para corregir.
        $previos = ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->whereDate('fecha', $fecha->toDateString())
            ->pluck('litros', 'animal_id');

        return view('leche.control-crear', [
            'fecha' => $fecha,
            'vacas' => $vacas,
            'previos' => $previos,
            'esCorreccion' => $previos->isNotEmpty(),
        ]);
    }

    /** Guarda (o corrige) el control completo de una fecha. */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'litros' => ['required', 'array', 'min:1'],
            'litros.*' => ['nullable', 'numeric', 'min:0', 'max:200'],
        ], [
            'litros.required' => 'Anota al menos una vaca para guardar el control.',
        ]);

        $inquilino = Auth::user()->inquilino_id;
        $fecha = Carbon::parse($datos['fecha'])->startOfDay();

        // Solo se aceptan animales de la finca y con litros anotados.
        $idsPermitidos = $this->vacasEnOrdeno()->pluck('id')->all();

        $filas = collect($datos['litros'])
            ->filter(fn ($litros, $animalId): bool => $litros !== null && $litros !== ''
                && in_array((int) $animalId, $idsPermitidos, true))
            ->map(fn ($litros, $animalId): array => [
                'animal_id' => (int) $animalId,
                'litros' => (float) $litros,
            ])
            ->values();

        if ($filas->isEmpty()) {
            return back()->withInput()->with('warning', 'No se anotó ningún litro: el control no se guardó.');
        }

        DB::transaction(function () use ($filas, $fecha, $inquilino): void {
            // Corregir un control existente: se borra y se vuelve a escribir.
            ProduccionLeche::query()
                ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
                ->whereDate('fecha', $fecha->toDateString())
                ->delete();

            foreach ($filas as $fila) {
                ProduccionLeche::create([
                    'inquilino_id' => $inquilino,
                    'animal_id' => $fila['animal_id'],
                    'fecha' => $fecha->toDateString(),
                    'turno' => 'control',
                    'tipo_registro' => ProduccionLeche::TIPO_CONTROL,
                    'litros' => $fila['litros'],
                ]);
            }
        });

        return redirect()
            ->route('leche.control.show', ['fecha' => $fecha->toDateString()])
            ->with('success', 'Control guardado: '.$filas->count().' vacas, '.
                number_format($filas->sum('litros'), 1, ',', '.').' L.');
    }

    /** Detalle de un control, con comparación contra el anterior. */
    public function show(string $fecha): View
    {
        $dia = Carbon::parse($fecha)->startOfDay();

        $filas = ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->whereDate('fecha', $dia->toDateString())
            ->with('animal:id,codigo_interno,lote_id')
            ->get();

        abort_if($filas->isEmpty(), 404);

        $anterior = ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->whereDate('fecha', '<', $dia->toDateString())
            ->max(DB::raw('DATE(fecha)'));

        $previos = $anterior
            ? ProduccionLeche::query()
                ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
                ->whereDate('fecha', $anterior)
                ->pluck('litros', 'animal_id')
            : collect();

        $total = (float) $filas->sum('litros');

        return view('leche.control-show', [
            'fecha' => $dia,
            'filas' => $filas->sortByDesc('litros')->values(),
            'total' => $total,
            'anterior' => $anterior,
            'previos' => $previos,
            'promedio' => $total / max(1, $filas->count()),
        ]);
    }

    /** Ranking de las vacas en un control (litros y % del total). */
    private function ranking(Carbon $dia): Collection
    {
        return ProduccionLeche::query()
            ->where('tipo_registro', ProduccionLeche::TIPO_CONTROL)
            ->whereDate('fecha', $dia->toDateString())
            ->with('animal:id,codigo_interno')
            ->orderByDesc('litros')
            ->limit(10)
            ->get();
    }

    /**
     * Vacas a las que se les mide: las del lote de ordeño si existe, y si no
     * todas las hembras activas marcadas como vaca de ordeño.
     *
     * @return Collection<int, Animal>
     */
    private function vacasEnOrdeno(): Collection
    {
        $inquilino = Auth::user()->inquilino_id;

        $lotesOrdeno = Lote::query()
            ->where('tipo', 'ordeno')
            ->pluck('id');

        return Animal::query()
            ->where('inquilino_id', $inquilino)
            ->where('sexo', 'H')
            ->where('estado', 'activo')
            ->when($lotesOrdeno->isNotEmpty(), fn ($q) => $q->whereIn('lote_id', $lotesOrdeno))
            ->when($lotesOrdeno->isEmpty(), fn ($q) => $q->whereIn('categoria', ['vaca_ordeno', 'madre']))
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno', 'categoria', 'lote_id']);
    }
}
