<?php

namespace App\Observers;

use App\Models\Venta;
use App\Services\SincronizarMovimientos;

/**
 * Cada venta entra al libro único como ingreso.
 */
class VentaObserver
{
    public function __construct(private readonly SincronizarMovimientos $sincronizar) {}

    public function saved(Venta $venta): void
    {
        $this->sincronizar->desdeVenta($venta);
    }

    public function deleted(Venta $venta): void
    {
        $this->sincronizar->eliminar('venta', $venta->id);
    }
}
