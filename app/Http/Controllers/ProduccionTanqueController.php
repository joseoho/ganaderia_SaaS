<?php

namespace App\Http\Controllers;

use App\Models\ProduccionTanque;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ordeño del día medido en el tanque.
 *
 * La pantalla pide lo mínimo: en cada turno, litros y vacas ordeñadas. Con eso
 * se calcula litros por vaca, promedio del turno y la tendencia del mes. El
 * detalle por vaca (control lechero) es otra pantalla y se hace 2-4 veces al
 * mes, no todos los días.
 */
class ProduccionTanqueController extends Controller
{
    public function index(Request $request): View
    {
        $inquilino = Auth::user()->inquilino_id;

        // Si la fecha viene vacia, mal escrita o del futuro, se usa hoy: un
        // valor raro en la URL no debe romper la pantalla ni mentir.
        $fecha = now()->startOfDay();

        if ($request->filled('fecha')) {
            try {
                $pedida = Carbon::parse((string) $request->input('fecha'))->startOfDay();

                if ($pedida->lessThanOrEqualTo(now()->startOfDay())) {
                    $fecha = $pedida;
                }
            } catch (\Throwable) {
                // Se queda con hoy.
            }
        }

        $delDia = ProduccionTanque::query()
            ->whereDate('fecha', $fecha->toDateString())
            ->get()
            ->keyBy('turno');

        $ultimos = ProduccionTanque::query()
            ->where('fecha', '>=', $fecha->copy()->subDays(29)->toDateString())
            ->orderByDesc('fecha')
            ->orderByRaw("FIELD(turno, 'manana', 'tarde', 'unico')")
            ->limit(60)
            ->get();

        $litrosMes = (float) ProduccionTanque::query()
            ->whereBetween('fecha', [$fecha->copy()->startOfMonth(), $fecha->copy()->endOfMonth()])
            ->sum('litros');

        $vacasMes = (int) ProduccionTanque::query()
            ->whereBetween('fecha', [$fecha->copy()->startOfMonth(), $fecha->copy()->endOfMonth()])
            ->sum('vacas_ordenadas');

        return view('produccion.tanque', [
            'fecha' => $fecha,
            'delDia' => $delDia,
            'ultimos' => $ultimos,
            'turnos' => ProduccionTanque::TURNOS,
            'litrosMes' => $litrosMes,
            'litrosPorVacaMes' => $vacasMes > 0 ? round($litrosMes / $vacasMes, 2) : null,
            'esHoy' => $fecha->isSameDay(now()),
        ]);
    }

    /**
     * Guarda el turno. Si ya existe ese turno en esa fecha, lo corrige en vez de
     * duplicarlo: en el campo se anota y a veces se corrige después.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'turno' => ['required', Rule::in(array_keys(ProduccionTanque::TURNOS))],
            'litros' => ['required', 'numeric', 'min:0', 'max:100000'],
            'vacas_ordenadas' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'litros_autoconsumo' => ['nullable', 'numeric', 'min:0', 'lte:litros'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'litros_autoconsumo.lte' => 'El autoconsumo no puede ser mayor que los litros del tanque.',
        ]);

        $registro = ProduccionTanque::query()
            ->whereDate('fecha', $datos['fecha'])
            ->where('turno', $datos['turno'])
            ->first();

        $valores = [
            'inquilino_id' => Auth::user()->inquilino_id,
            'fecha' => $datos['fecha'],
            'turno' => $datos['turno'],
            'litros' => $datos['litros'],
            'vacas_ordenadas' => $datos['vacas_ordenadas'] ?? null,
            'litros_autoconsumo' => $datos['litros_autoconsumo'] ?? 0,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        if ($registro !== null) {
            $registro->update($valores);
            $mensaje = 'Ordeño corregido: '.ProduccionTanque::TURNOS[$datos['turno']].' del '.
                Carbon::parse($datos['fecha'])->format('d/m/Y').'.';
        } else {
            ProduccionTanque::create($valores);
            $mensaje = 'Ordeño guardado: '.$datos['litros'].' L en el turno de la '.
                mb_strtolower(ProduccionTanque::TURNOS[$datos['turno']]).'.';
        }

        return redirect()
            ->route('leche.tanque.index', ['fecha' => $datos['fecha']])
            ->with('success', $mensaje);
    }

    public function destroy(ProduccionTanque $tanque): RedirectResponse
    {
        abort_unless((int) $tanque->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        $tanque->delete();

        return back()->with('success', 'Registro de ordeño eliminado.');
    }
}
