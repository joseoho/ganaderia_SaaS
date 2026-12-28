<?php

namespace App\Http\Controllers;

use App\Models\Galpon;
use App\Models\LoteAve;
use App\Models\RegistroAve;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Aves: galpones, lotes y el parte diario.
 *
 * Una finca avícola no registra ave por ave: anota el parte del lote (huevos,
 * muertes, alimento y peso) y de ahí salen la postura, la mortalidad y la
 * conversión. El módulo es opcional y se enciende en Configuración.
 */
class AvesController extends Controller
{
    public function index(): View
    {
        $lotes = LoteAve::query()
            ->with('galpon:id,nombre')
            ->withCount('registros')
            ->orderByDesc('estado')
            ->orderBy('nombre')
            ->get();

        return view('aves.index', [
            'lotes' => $lotes,
            'resumenes' => $lotes->mapWithKeys(fn (LoteAve $l): array => [$l->id => $this->resumen($l)]),
            'tipos' => LoteAve::TIPOS,
        ]);
    }

    public function create(): View
    {
        return view('aves.create', [
            'galpones' => Galpon::query()->orderBy('nombre')->get(),
            'tipos' => LoteAve::TIPOS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'galpon_nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('galpones', 'nombre')->where('inquilino_id', Auth::user()->inquilino_id),
            ],
            'galpon_capacidad' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('lotes_aves', 'nombre')->where('inquilino_id', Auth::user()->inquilino_id),
            ],
            'tipo' => ['required', Rule::in(array_keys(LoteAve::TIPOS))],
            'fecha_entrada' => ['required', 'date', 'before_or_equal:today'],
            'cantidad_inicial' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notas' => ['nullable', 'string', 'max:255'],
        ], [
            'galpon_nombre.unique' => 'Ya existe un galpón con ese nombre en la finca.',
            'nombre.unique' => 'Ya existe un lote con ese nombre en la finca.',
        ]);

        DB::transaction(function () use ($datos): void {
            $galpon = Galpon::create([
                'inquilino_id' => Auth::user()->inquilino_id,
                'nombre' => $datos['galpon_nombre'],
                'capacidad' => $datos['galpon_capacidad'] ?? null,
            ]);

            LoteAve::create([
                'inquilino_id' => Auth::user()->inquilino_id,
                'galpon_id' => $galpon->id,
                'nombre' => $datos['nombre'],
                'tipo' => $datos['tipo'],
                'fecha_entrada' => $datos['fecha_entrada'],
                'cantidad_inicial' => $datos['cantidad_inicial'],
                'estado' => LoteAve::ACTIVO,
                'notas' => $datos['notas'] ?? null,
            ]);
        });

        return redirect()->route('aves.index')->with('success', 'Galpón y lote creados.');
    }

    public function show(LoteAve $lote): View
    {
        $this->autorizar($lote);

        $registros = $lote->registros()->orderByDesc('fecha')->limit(60)->get();
        $resumen = $this->resumen($lote);

        return view('aves.show', [
            'lote' => $lote,
            'registros' => $registros,
            'resumen' => $resumen,
            'tipos' => LoteAve::TIPOS,
        ]);
    }

    /** Guarda o corrige el parte de un día. */
    public function registrar(Request $request, LoteAve $lote): RedirectResponse
    {
        $this->autorizar($lote);

        if (! $lote->estaActivo()) {
            return back()->with('warning', 'El lote está cerrado: no se le pueden anotar días.');
        }

        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'huevos' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'mortalidad' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'alimento_kg' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'peso_promedio' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $registro = RegistroAve::query()->firstOrNew([
            'lote_ave_id' => $lote->id,
            'fecha' => $datos['fecha'],
        ]);

        $registro->fill([
            'inquilino_id' => $lote->inquilino_id,
            'huevos' => $datos['huevos'] ?? 0,
            'mortalidad' => $datos['mortalidad'] ?? 0,
            'alimento_kg' => $datos['alimento_kg'] ?? 0,
            'peso_promedio' => $datos['peso_promedio'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
        ])->save();

        return back()->with('success', 'Parte del '.Carbon::parse($datos['fecha'])->format('d/m/Y').' guardado.');
    }

    public function cerrar(LoteAve $lote): RedirectResponse
    {
        $this->autorizar($lote);

        if (! $lote->estaActivo()) {
            return back()->with('warning', 'Ese lote ya estaba cerrado.');
        }

        $lote->update(['estado' => LoteAve::CERRADO, 'fecha_salida' => now()->toDateString()]);

        return back()->with('success', 'Lote cerrado. Su historial queda guardado.');
    }

    public function destroy(LoteAve $lote): RedirectResponse
    {
        $this->autorizar($lote);

        $lote->delete();

        return redirect()->route('aves.index')->with('success', 'Lote eliminado con su historial.');
    }

    /**
     * Indicadores del lote: aves vivas, mortalidad, postura promedio y
     * conversión (kilos de alimento por docena de huevos o por kilo ganado).
     *
     * @return array{aves_vivas: int, mortalidad_total: int, mortalidad_pct: float, huevos: int, dias: int, postura_pct: float|null, alimento: float, conversion: float|null}
     */
    private function resumen(LoteAve $lote): array
    {
        $registros = $lote->registros()->orderBy('fecha')->get();

        $mortalidad = (int) $registros->sum('mortalidad');
        $huevos = (int) $registros->sum('huevos');
        $alimento = (float) $registros->sum('alimento_kg');
        $dias = $registros->count();
        $vivas = max(0, (int) $lote->cantidad_inicial - $mortalidad);

        // Postura: promedio de huevos por ave viva al día (%).
        $postura = null;
        $conHuevos = $registros->filter(fn (RegistroAve $r): bool => $r->huevos > 0);

        if ($conHuevos->isNotEmpty() && $vivas > 0) {
            $postura = round(($conHuevos->sum('huevos') / max(1, $conHuevos->count())) / $vivas * 100, 2);
        }

        // Conversión: kg de alimento por docena de huevos (postura) o por kg de
        // peso vivo estimado (engorde).
        $conversion = null;

        if ($alimento > 0) {
            if ($lote->tipo === LoteAve::POSTURA && $huevos > 0) {
                $conversion = round($alimento / ($huevos / 12), 2);
            } elseif ($lote->tipo === LoteAve::ENGORDE && $vivas > 0) {
                $pesoPromedio = (float) $registros->last()?->peso_promedio;

                if ($pesoPromedio > 0) {
                    // $vivas y $pesoPromedio son positivos: los kilos vivos tambien.
                    $kilosVivos = $vivas * $pesoPromedio;
                    $conversion = round($alimento / $kilosVivos, 2);
                }
            }
        }

        return [
            'aves_vivas' => $vivas,
            'mortalidad_total' => $mortalidad,
            'mortalidad_pct' => $lote->cantidad_inicial > 0
                ? round($mortalidad / $lote->cantidad_inicial * 100, 2)
                : 0.0,
            'huevos' => $huevos,
            'dias' => $dias,
            'postura_pct' => $postura,
            'alimento' => round($alimento, 2),
            'conversion' => $conversion,
        ];
    }

    private function autorizar(LoteAve $lote): void
    {
        abort_unless((int) $lote->inquilino_id === (int) Auth::user()->inquilino_id, 404);
    }
}
