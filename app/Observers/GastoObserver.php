<?php

namespace App\Observers;

use App\Models\Gastos;
use App\Services\SincronizarMovimientos;

/**
 * Cada gasto entra al libro único como egreso, con su categoría.
 */
class GastoObserver
{
    public function __construct(private readonly SincronizarMovimientos $sincronizar) {}

    public function saved(Gastos $gasto): void
    {
        $this->sincronizar->desdeGasto($gasto);
    }

    public function deleted(Gastos $gasto): void
    {
        $this->sincronizar->eliminar('gasto', $gasto->id);
    }
}
