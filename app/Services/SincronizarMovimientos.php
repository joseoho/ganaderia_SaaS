<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Movimiento;
use App\Models\Venta;
use App\Support\Moneda;

/**
 * Mantiene el libro único sincronizado con compras, ventas y gastos.
 *
 * Se dispara desde observadores de los modelos, no desde los controladores: así
 * también entra lo que se crea por importación o por el arrime de leche, sin
 * depender de que cada pantalla se acuerde de avisar.
 *
 * Es idempotente: el movimiento se busca por `origen` + `origen_id`.
 */
class SincronizarMovimientos
{
    public function desdeCompra(Compra $compra): Movimiento
    {
        return $this->guardar('compra', $compra->inquilino_id, $compra->id, [
            'tipo' => Movimiento::EGRESO,
            'categoria' => 'Compra',
            'contraparte' => $compra->proveedor,
            'descripcion' => $compra->descripcion,
            'fecha' => $compra->fecha,
            'monto' => (float) $compra->monto_total,
            'moneda' => $compra->moneda ?? Moneda::USD,
            'tasa' => $compra->tasa,
            'monto_usd' => $compra->monto_usd,
        ]);
    }

    public function desdeVenta(Venta $venta): Movimiento
    {
        return $this->guardar('venta', $venta->inquilino_id, $venta->id, [
            'tipo' => Movimiento::INGRESO,
            'categoria' => 'Venta',
            'contraparte' => $venta->cliente,
            'descripcion' => $venta->descripcion,
            'fecha' => $venta->fecha,
            'monto' => (float) $venta->monto_total,
            'moneda' => $venta->moneda ?? Moneda::USD,
            'tasa' => $venta->tasa,
            'monto_usd' => $venta->monto_usd,
        ]);
    }

    public function desdeGasto(Gastos $gasto): Movimiento
    {
        return $this->guardar('gasto', $gasto->inquilino_id, $gasto->id, [
            'tipo' => Movimiento::EGRESO,
            'categoria' => $gasto->categoria ?: 'Gasto',
            'contraparte' => null,
            'descripcion' => $gasto->descripcion,
            'fecha' => $gasto->fecha,
            'monto' => (float) $gasto->monto,
            'moneda' => $gasto->moneda ?? Moneda::USD,
            'tasa' => $gasto->tasa,
            'monto_usd' => $gasto->monto_usd,
        ]);
    }

    /** Quita del libro el movimiento de un registro que se borró. */
    public function eliminar(string $origen, int $origenId): void
    {
        Movimiento::withoutTenantScope()
            ->where('origen', $origen)
            ->where('origen_id', $origenId)
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(string $origen, int $inquilinoId, int $registroId, array $datos): Movimiento
    {
        // Si el registro no trae monto en USD (moneda sin tasa) se intenta ahora.
        $montoUsd = $datos['monto_usd'] ?? null;

        if ($montoUsd === null) {
            $montoUsd = Moneda::aUsd((float) $datos['monto'], (string) $datos['moneda'], $datos['fecha']);
        }

        $movimiento = Movimiento::withoutTenantScope()->firstOrNew([
            'origen' => $origen,
            'origen_id' => $registroId,
        ]);

        $movimiento->fill([
            'inquilino_id' => $inquilinoId,
            'tipo' => $datos['tipo'],
            'categoria' => (string) $datos['categoria'],
            'contraparte' => $datos['contraparte'],
            'descripcion' => $datos['descripcion'],
            'fecha' => $datos['fecha'],
            'moneda' => $datos['moneda'],
            'tasa' => $datos['tasa'] ?? Moneda::tasa((string) $datos['moneda'], $datos['fecha']),
            'monto' => $datos['monto'],
            'monto_usd' => $montoUsd,
        ]);

        $movimiento->save();

        return $movimiento;
    }
}
