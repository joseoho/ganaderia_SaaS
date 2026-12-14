<?php

namespace App\Support;

use App\Models\TasaCambio;
use Carbon\Carbon;

/**
 * Conversión a dólares, la moneda base del negocio.
 *
 * Toda la aplicación suma en USD: un movimiento en bolívares se valoriza con la
 * tasa de **su fecha**, no con la de hoy. Si no hay tasa cargada para ese día se
 * usa la última anterior, y si no hay ninguna se deja el monto en USD nulo para
 * que el informe lo note en vez de inventar un número.
 */
final class Moneda
{
    /** Dólares: la base. */
    public const USD = 'USD';

    /** @var array<string, string> */
    public const MONEDAS = [
        self::USD => 'Dólares (USD)',
        'VES' => 'Bolívares (VES)',
        'COP' => 'Pesos colombianos (COP)',
    ];

    /** Monedas que necesitan tasa (todo menos la base). */
    public static function necesitaTasa(string $moneda): bool
    {
        return strtoupper($moneda) !== self::USD;
    }

    /**
     * Tasa vigente a una fecha: la de ese día o, si no hay, la última anterior.
     * Devuelve cuántas unidades de la moneda equivalen a 1 USD.
     */
    public static function tasa(string $moneda, Carbon|string|null $fecha = null): ?float
    {
        $moneda = strtoupper($moneda);

        if ($moneda === self::USD) {
            return 1.0;
        }

        $dia = $fecha === null
            ? now()->toDateString()
            : Carbon::parse($fecha)->toDateString();

        $tasa = TasaCambio::query()
            ->where('moneda', $moneda)
            ->whereDate('fecha', '<=', $dia)
            ->orderByDesc('fecha')
            ->first();

        // Datos viejos cargados antes de tener tasas: si no hay nada anterior,
        // se usa la primera tasa conocida para no dejar el informe en cero.
        if ($tasa === null) {
            $tasa = TasaCambio::query()
                ->where('moneda', $moneda)
                ->orderBy('fecha')
                ->first();
        }

        return $tasa !== null ? (float) $tasa->valor : null;
    }

    /** Convierte un monto a USD con la tasa indicada (o la vigente). */
    public static function aUsd(float $monto, string $moneda, Carbon|string|null $fecha = null, ?float $tasaExplicita = null): ?float
    {
        $tasa = $tasaExplicita ?? self::tasa($moneda, $fecha);

        if ($tasa === null || $tasa <= 0) {
            return null;
        }

        return round($monto / $tasa, 2);
    }

    /** Convierte de USD a la moneda con la tasa indicada. */
    public static function desdeUsd(float $montoUsd, float $tasa): float
    {
        return $tasa > 0 ? round($montoUsd * $tasa, 2) : 0.0;
    }

    /**
     * Campos que se guardan junto a cualquier monto.
     *
     * Devuelve la moneda normalizada, la tasa usada (1 para USD) y el monto en
     * dólares. Si la moneda no es USD y no hay tasa, el monto en USD queda nulo:
     * mejor un hueco visible que un número inventado.
     *
     * @return array{moneda: string, tasa: float|null, monto_usd: float|null}
     */
    public static function campos(float $monto, ?string $moneda, Carbon|string|null $fecha = null): array
    {
        $moneda = strtoupper(trim((string) $moneda)) ?: self::USD;

        // Como la gente lo escribe en las planillas.
        $moneda = match ($moneda) {
            'BS', 'BS.', 'BSS', 'BOLIVAR', 'BOLIVARES', 'BOLÍVARES', 'VES.' => 'VES',
            'COP$', 'PESO', 'PESOS', 'PESOS COLOMBIANOS' => 'COP',
            'US$', 'USD$', 'DOLAR', 'DÓLAR', 'DOLARES', 'DÓLARES' => 'USD',
            default => $moneda,
        };

        if (! array_key_exists($moneda, self::MONEDAS)) {
            $moneda = self::USD;
        }

        if (! self::necesitaTasa($moneda)) {
            return ['moneda' => self::USD, 'tasa' => 1.0, 'monto_usd' => round($monto, 2)];
        }

        $tasa = self::tasa($moneda, $fecha);

        return [
            'moneda' => $moneda,
            'tasa' => $tasa,
            'monto_usd' => $tasa !== null ? self::aUsd($monto, $moneda, $fecha, $tasa) : null,
        ];
    }

    public static function etiqueta(string $moneda): string
    {
        return self::MONEDAS[strtoupper($moneda)] ?? strtoupper($moneda);
    }

    /**
     * El mismo monto en las tres monedas, con la tasa de la fecha indicada.
     *
     * Es lo que se muestra en informes y paneles: dólares (base) y su equivalente
     * en bolívares y pesos. Si no hay tasa para esa fecha, la moneda queda en
     * null y la vista muestra «—» en vez de un número falso.
     *
     * @return array{usd: float, ves: float|null, cop: float|null}
     */
    public static function equivalentes(float $usd, Carbon|string|null $fecha = null): array
    {
        $tasaVes = self::tasa('VES', $fecha);
        $tasaCop = self::tasa('COP', $fecha);

        return [
            'usd' => round($usd, 2),
            'ves' => $tasaVes !== null ? round($usd * $tasaVes, 2) : null,
            'cop' => $tasaCop !== null ? round($usd * $tasaCop, 2) : null,
        ];
    }

    /** Símbolo corto para mostrar montos. */
    public static function simbolo(string $moneda): string
    {
        return match (strtoupper($moneda)) {
            'VES' => 'Bs',
            'COP' => 'COP$',
            default => '$',
        };
    }
}
