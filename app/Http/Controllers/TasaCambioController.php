<?php

namespace App\Http\Controllers;

use App\Models\TasaCambio;
use App\Services\RecalcularMontos;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tasas de cambio: el número con el que se valoriza todo en dólares.
 *
 * El dueño carga la tasa del BCV (o la que use) por fecha. Los movimientos toman
 * la tasa de su propio día, así un informe viejo no cambia cuando la tasa sube.
 */
class TasaCambioController extends Controller
{
    public function index(): View
    {
        return view('tasas.index', [
            'tasas' => TasaCambio::query()->orderByDesc('fecha')->orderBy('moneda')->limit(60)->get(),
            'monedas' => array_filter(Moneda::MONEDAS, fn (string $etiqueta, string $clave): bool => Moneda::necesitaTasa($clave), ARRAY_FILTER_USE_BOTH),
            'fuentes' => TasaCambio::FUENTES,
            'vigentes' => [
                'VES' => Moneda::tasa('VES'),
                'COP' => Moneda::tasa('COP'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'moneda' => ['required', Rule::in(array_keys(Moneda::MONEDAS)), Rule::notIn([Moneda::USD])],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'valor' => ['required', 'numeric', 'min:0.0001'],
            'fuente' => ['required', Rule::in(array_keys(TasaCambio::FUENTES))],
        ], [
            'valor.min' => 'La tasa debe ser mayor que cero.',
        ]);

        // Una tasa por moneda y día: si se repite, se corrige.
        TasaCambio::query()->updateOrCreate(
            ['moneda' => $datos['moneda'], 'fecha' => $datos['fecha']],
            ['valor' => $datos['valor'], 'fuente' => $datos['fuente']]
        );

        // Si habia registros de esa moneda sin monto en USD (tasa cargada tarde),
        // se completan ahora con esta tasa.
        $completados = app(RecalcularMontos::class)->completarSinTasa($datos['moneda']);

        $mensaje = 'Tasa guardada: 1 USD = '.number_format((float) $datos['valor'], 2, ',', '.').' '.$datos['moneda'].'.';

        if ($completados > 0) {
            $mensaje .= ' Se completaron '.$completados.' registro(s) que estaban sin monto en dolares.';
        }

        return back()->with('success', $mensaje);
    }

    public function destroy(TasaCambio $tasa): RedirectResponse
    {
        $tasa->delete();

        return back()->with('success', 'Tasa eliminada.');
    }
}
