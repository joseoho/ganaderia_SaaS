<?php

namespace App\Console\Commands;

use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Movimiento;
use App\Models\Venta;
use App\Services\SincronizarMovimientos;
use Illuminate\Console\Command;

/**
 * Llena el libro único con lo que ya existía antes de la Fase 5.
 *
 * Recorre compras, ventas y gastos y crea su movimiento. Es idempotente: los que
 * ya están se actualizan, no se duplican.
 */
class SincronizarMovimientosCommand extends Command
{
    protected $signature = 'movimientos:sincronizar {--finca= : Id de la ganadería (por defecto, todas)}';

    protected $description = 'Carga en el libro único las compras, ventas y gastos existentes';

    public function handle(SincronizarMovimientos $sincronizar): int
    {
        $finca = $this->option('finca') !== null ? (int) $this->option('finca') : null;
        $contador = 0;

        $filtrar = fn ($consulta) => $finca !== null ? $consulta->where('inquilino_id', $finca) : $consulta;

        $registros = collect()
            ->merge($filtrar(Compra::withoutTenantScope())->get())
            ->merge($filtrar(Venta::withoutTenantScope())->get())
            ->merge($filtrar(Gastos::withoutTenantScope())->get());

        foreach ($registros as $registro) {
            if ($registro instanceof Compra) {
                $sincronizar->desdeCompra($registro);
            } elseif ($registro instanceof Venta) {
                $sincronizar->desdeVenta($registro);
            } elseif ($registro instanceof Gastos) {
                $sincronizar->desdeGasto($registro);
            }

            $contador++;
        }

        $this->info(sprintf(
            'Movimientos sincronizados: %d registros (el libro tiene %d).',
            $contador,
            Movimiento::withoutTenantScope()->count()
        ));

        return self::SUCCESS;
    }
}
