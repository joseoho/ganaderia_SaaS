<?php

namespace App\Console\Commands;

use App\Services\RecalcularMontos;
use App\Support\Moneda;
use Illuminate\Console\Command;

/**
 * Repara los montos en dólares de lo ya registrado.
 *
 * Sin opciones completa solo los registros que quedaron sin monto en USD (porque
 * la tasa se cargó después). Con `--todo` recalcula todos los registros de una
 * moneda, útil tras corregir tasas viejas.
 */
class RecalcularMontosCommand extends Command
{
    protected $signature = 'montos:recalcular
                            {--finca= : Id de la ganadería (por defecto, todas)}
                            {--moneda= : Solo una moneda (VES, COP)}
                            {--todo : Recalcula también los que ya tienen monto en USD}';

    protected $description = 'Completa o recalcula el monto en dólares de compras, ventas, gastos y arrimes';

    public function handle(RecalcularMontos $recalcular): int
    {
        $finca = $this->option('finca') !== null ? (int) $this->option('finca') : null;
        $moneda = $this->option('moneda') !== null ? strtoupper((string) $this->option('moneda')) : null;

        if ($this->option('todo')) {
            $monedas = $moneda !== null ? [$moneda] : ['VES', 'COP'];
            $total = 0;

            foreach ($monedas as $cada) {
                $total += $recalcular->forzar($cada, $finca);
            }

            $this->info('Registros recalculados: '.$total);

            return self::SUCCESS;
        }

        $total = $recalcular->completarSinTasa($moneda, $finca);

        $this->info(sprintf(
            'Registros completados: %d%s.',
            $total,
            $moneda !== null ? ' ('.$moneda.')' : ''
        ));

        if ($moneda === null) {
            $this->line('Monedas conocidas: '.implode(', ', array_keys(Moneda::MONEDAS)).'.');
        }

        return self::SUCCESS;
    }
}
