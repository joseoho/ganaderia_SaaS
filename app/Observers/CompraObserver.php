<?php

namespace App\Observers;

use App\Models\Compra;
use App\Services\SincronizarMovimientos;

/**
 * Cada compra entra al libro único como egreso, sin importar desde qué pantalla
 * se haya creado (formulario, importación, consola).
 */
class CompraObserver
{
    public function __construct(private readonly SincronizarMovimientos $sincronizar) {}

    public function saved(Compra $compra): void
    {
        $this->sincronizar->desdeCompra($compra);
    }

    public function deleted(Compra $compra): void
    {
        $this->sincronizar->eliminar('compra', $compra->id);
    }
}
