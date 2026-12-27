<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Auditoria;
use App\Models\ProduccionCarne;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Recalcula la cadena de pesajes de un animal.
 *
 * Es el único lugar donde se calculan `peso_anterior` y `ganancia_diaria`. Antes
 * cada acción (crear, editar, borrar, importar) lo hacía a su manera y dejaba
 * los pesajes posteriores con datos viejos: si se corregía un peso intermedio,
 * los siguientes seguían comparando contra el peso anterior equivocado.
 *
 * La regla es simple y siempre la misma: se ordenan los pesajes por fecha (y por
 * id cuando hay dos el mismo día) y cada uno se compara contra el inmediatamente
 * anterior. El primero queda sin peso anterior ni ganancia.
 */
class RecalcularPesajes
{
    /**
     * Recalcula todos los pesajes del animal y guarda solo los que cambian.
     *
     * @return int cuántos registros se actualizaron
     */
    public function delAnimal(Animal $animal): int
    {
        // Los campos derivados (peso anterior y ganancia) no son decisiones de
        // nadie: no se registran en la bitacora.
        return Auditoria::sinRegistrar(function () use ($animal): int {
            /** @var Collection<int, ProduccionCarne> $pesajes */
            $pesajes = ProduccionCarne::query()
                ->where('animal_id', $animal->id)
                ->orderBy('fecha')
                ->orderBy('id')
                ->get();

            $actualizados = 0;
            $anterior = null;

            foreach ($pesajes as $pesaje) {
                $pesoAnterior = $anterior?->peso !== null ? (float) $anterior->peso : null;
                $ganancia = null;

                if ($anterior !== null && $pesoAnterior !== null) {
                    $dias = max(1, Carbon::parse($anterior->fecha)->diffInDays(Carbon::parse($pesaje->fecha)));
                    $ganancia = round(((float) $pesaje->peso - $pesoAnterior) / $dias, 3);
                }

                $cambia = (float) $pesaje->peso_anterior !== (float) $pesoAnterior
                    || (float) $pesaje->ganancia_diaria !== (float) $ganancia;

                if ($cambia) {
                    $pesaje->peso_anterior = $pesoAnterior;
                    $pesaje->ganancia_diaria = $ganancia;
                    $pesaje->save();
                    $actualizados++;
                }

                $anterior = $pesaje;
            }

            return $actualizados;
        });
    }

    /**
     * Resumen de un conjunto de pesajes: kg ganados y ganancia diaria real.
     *
     * Sumar `ganancia_diaria` no tiene sentido (son kg por día, no kg). Lo que
     * vale es el peso final menos el inicial y dividir por los días transcurridos.
     *
     * @param  Collection<int, ProduccionCarne>  $pesajes
     * @return array{kg_ganados: float, dias: int, ganancia_diaria: float|null, primero: float|null, ultimo: float|null}
     */
    public function resumen(Collection $pesajes): array
    {
        $ordenados = $pesajes
            ->sortBy([['fecha', 'asc'], ['id', 'asc']])
            ->values();

        if ($ordenados->isEmpty()) {
            return ['kg_ganados' => 0.0, 'dias' => 0, 'ganancia_diaria' => null, 'primero' => null, 'ultimo' => null];
        }

        $primero = (float) $ordenados->first()->peso;
        $ultimo = (float) $ordenados->last()->peso;
        $dias = (int) Carbon::parse($ordenados->first()->fecha)
            ->diffInDays(Carbon::parse($ordenados->last()->fecha));

        $kgGanados = round($ultimo - $primero, 2);

        return [
            'kg_ganados' => $kgGanados,
            'dias' => $dias,
            'ganancia_diaria' => $dias > 0 ? round($kgGanados / $dias, 3) : null,
            'primero' => $primero,
            'ultimo' => $ultimo,
        ];
    }
}
