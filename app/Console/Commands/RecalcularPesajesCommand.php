<?php

namespace App\Console\Commands;

use App\Models\Animal;
use App\Services\RecalcularPesajes;
use Illuminate\Console\Command;

/**
 * Recalcula la cadena de pesajes de todas las fincas (o de una).
 *
 * Sirve para reparar datos que quedaron incoherentes antes de la Fase 3.1:
 * pesajes con ganancia diaria inventada, o posteriores comparando contra un peso
 * que ya no existe. Es idempotente: correrlo dos veces no cambia nada.
 */
class RecalcularPesajesCommand extends Command
{
    protected $signature = 'pesajes:recalcular {--finca= : Id de la ganadería (por defecto, todas)}';

    protected $description = 'Recalcula peso anterior y ganancia diaria de todos los pesajes';

    public function handle(RecalcularPesajes $recalcular): int
    {
        $consulta = Animal::query()->whereHas('produccionCarne');

        if ($this->option('finca') !== null) {
            $consulta->where('inquilino_id', (int) $this->option('finca'));
        }

        $animales = $consulta->get();
        $actualizados = 0;

        foreach ($animales as $animal) {
            $actualizados += $recalcular->delAnimal($animal);
        }

        $this->info(sprintf(
            'Pesajes revisados: %d animales, %d registros corregidos.',
            $animales->count(),
            $actualizados
        ));

        return self::SUCCESS;
    }
}
