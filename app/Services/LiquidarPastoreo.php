<?php

namespace App\Services;

use App\Models\Pastoreo;
use App\Models\PastoreoAnimal;
use Illuminate\Support\Collection;

/**
 * Liquida un negocio de pastoreo: kilos ganados y quién se lleva qué.
 *
 * Las dos modalidades del campo:
 *
 *  - «porcentaje»: la ganancia valorizada (kilos × precio de venta) se reparte
 *    entre dueño y cuidador según el porcentaje acordado.
 *  - «precio por kilo»: el cuidador cobra un precio fijo por kilo ganado y el
 *    dueño se queda con el resto de la ganancia valorizada.
 *
 * En los dos casos el dueño conserva el animal (o su valor inicial): la
 * liquidación es solo sobre la ganancia, no sobre el animal. Los kilos se suman
 * únicamente de los animales que ya salieron; los que siguen en el pastoreo no
 * cuentan ni como ganancia ni como pérdida.
 */
class LiquidarPastoreo
{
    /**
     * @return array{
     *     kilos_iniciales: float,
     *     kilos_finales: float,
     *     kilos_ganados: float,
     *     valor_inicial: float,
     *     precio_kilo: float|null,
     *     ganancia_valorizada: float|null,
     *     parte_dueno: float|null,
     *     parte_tercero: float|null,
     *     animales_sin_salida: int,
     *     cerrado: bool
     * }
     */
    public function calcular(Pastoreo $pastoreo): array
    {
        /** @var Collection<int, PastoreoAnimal> $animales */
        $animales = $pastoreo->animales()->get();

        $kilosIniciales = 0.0;
        $kilosFinales = 0.0;
        $kilosGanados = 0.0;
        $valorInicial = 0.0;
        $sinSalida = 0;

        foreach ($animales as $animal) {
            $kilosIniciales += (float) $animal->peso_inicial;
            $valorInicial += (float) ($animal->valor_inicial ?? 0);

            if ($animal->tieneSalida()) {
                $kilosFinales += (float) $animal->peso_final;
                $kilosGanados += (float) $animal->kilosGanados();
            } else {
                $sinSalida++;
            }
        }

        $kilosGanados = round($kilosGanados, 2);
        $precioKilo = $pastoreo->precio_kilo_cierre !== null ? (float) $pastoreo->precio_kilo_cierre : null;

        $gananciaValorizada = $precioKilo !== null ? round($kilosGanados * $precioKilo, 2) : null;
        $parteDueno = null;
        $parteTercero = null;

        if ($gananciaValorizada !== null) {
            if ($pastoreo->modalidad === Pastoreo::MODALIDAD_PRECIO_KILO) {
                $servicio = (float) ($pastoreo->precio_kilo_servicio ?? 0);
                $parteTercero = round($kilosGanados * $servicio, 2);
                $parteDueno = round($gananciaValorizada - $parteTercero, 2);
            } else {
                $porcentaje = (float) $pastoreo->porcentaje_dueno / 100;
                $parteDueno = round($gananciaValorizada * $porcentaje, 2);
                $parteTercero = round($gananciaValorizada - $parteDueno, 2);
            }
        }

        return [
            'kilos_iniciales' => round($kilosIniciales, 2),
            'kilos_finales' => round($kilosFinales, 2),
            'kilos_ganados' => $kilosGanados,
            'valor_inicial' => round($valorInicial, 2),
            'precio_kilo' => $precioKilo,
            'ganancia_valorizada' => $gananciaValorizada,
            'parte_dueno' => $parteDueno,
            'parte_tercero' => $parteTercero,
            'animales_sin_salida' => $sinSalida,
            'cerrado' => ! $pastoreo->estaAbierto(),
        ];
    }
}
