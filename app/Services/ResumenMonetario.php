<?php

namespace App\Services;

use App\Support\Moneda;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Suma montos en dólares y los devuelve también en bolívares y pesos.
 *
 * Un total con registros de fechas distintas no se puede convertir con una sola
 * tasa: cada registro pesa con la tasa **de su día**. Por eso se recorre y se
 * acumulan las tres cifras.
 */
class ResumenMonetario
{
    /**
     * @param  Collection<int, mixed>  $registros  con `monto_usd` y `fecha`
     * @return array{usd: float, ves: float, cop: float, sin_tasa: int}
     */
    public function de(Collection $registros): array
    {
        $usd = 0.0;
        $ves = 0.0;
        $cop = 0.0;
        $sinTasa = 0;

        foreach ($registros as $registro) {
            $montoUsd = $registro->monto_usd ?? null;

            if ($montoUsd === null) {
                $sinTasa++;

                continue;
            }

            $fecha = $registro->fecha ?? null;

            $usd += (float) $montoUsd;
            $equivalentes = Moneda::equivalentes((float) $montoUsd, $fecha instanceof Carbon ? $fecha : $fecha);
            $ves += (float) ($equivalentes['ves'] ?? 0);
            $cop += (float) ($equivalentes['cop'] ?? 0);

            if ($equivalentes['ves'] === null && $equivalentes['cop'] === null) {
                $sinTasa++;
            }
        }

        return [
            'usd' => round($usd, 2),
            'ves' => round($ves, 2),
            'cop' => round($cop, 2),
            'sin_tasa' => $sinTasa,
        ];
    }
}
