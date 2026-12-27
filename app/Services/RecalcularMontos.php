<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Compra;
use App\Models\EntregaLeche;
use App\Models\Gastos;
use App\Models\Venta;
use App\Support\Moneda;
use Illuminate\Database\Eloquent\Model;

/**
 * Vuelve a calcular la moneda, la tasa y el monto en USD de lo ya registrado.
 *
 * Sirve para dos casos reales:
 *  - Se cargó la tasa **después** de registrar: esos movimientos quedaron sin
 *    monto en USD.
 *  - Se editó un monto o una fecha y el USD quedó viejo (antes de la corrección).
 *
 * Se apoya en los modelos para que los observadores del libro único se enteren
 * del cambio.
 */
class RecalcularMontos
{
    /**
     * Registros con su monto original (compras y ventas usan monto_total,
     * gastos usa monto).
     *
     * @return array<class-string<Model>, string>
     */
    private function modelos(): array
    {
        return [
            Compra::class => 'monto_total',
            Venta::class => 'monto_total',
            Gastos::class => 'monto',
            EntregaLeche::class => 'monto_total',
        ];
    }

    /**
     * Completa el monto en USD de los registros que quedaron sin él.
     *
     * @return int cuántos se actualizaron
     */
    public function completarSinTasa(?string $moneda = null, ?int $fincaId = null): int
    {
        $actualizados = 0;

        foreach ($this->modelos() as $clase => $campoMonto) {
            $consulta = $clase::query()->withoutGlobalScopes()->whereNull('monto_usd');

            if ($moneda !== null) {
                $consulta->where('moneda', strtoupper($moneda));
            }

            if ($fincaId !== null) {
                $consulta->where('inquilino_id', $fincaId);
            }

            foreach ($consulta->get() as $registro) {
                if ($this->recalcular($registro, $campoMonto)) {
                    $actualizados++;
                }
            }
        }

        return $actualizados;
    }

    /**
     * Recalcula todos los registros de una moneda (para reparar datos viejos).
     *
     * @return int cuántos cambiaron
     */
    public function forzar(string $moneda, ?int $fincaId = null): int
    {
        $actualizados = 0;

        foreach ($this->modelos() as $clase => $campoMonto) {
            $consulta = $clase::query()->withoutGlobalScopes()->where('moneda', strtoupper($moneda));

            if ($fincaId !== null) {
                $consulta->where('inquilino_id', $fincaId);
            }

            foreach ($consulta->get() as $registro) {
                if ($this->recalcular($registro, $campoMonto, forzar: true)) {
                    $actualizados++;
                }
            }
        }

        return $actualizados;
    }

    private function recalcular(Model $registro, string $campoMonto, bool $forzar = false): bool
    {
        $campos = Moneda::campos(
            (float) $registro->getAttribute($campoMonto),
            (string) $registro->getAttribute('moneda'),
            $registro->getAttribute('fecha'),
        );

        if ($campos['monto_usd'] === null) {
            return false;
        }

        if (! $forzar
            && $registro->getAttribute('monto_usd') !== null
            && (float) $registro->getAttribute('monto_usd') === (float) $campos['monto_usd']) {
            return false;
        }

        // Recalculo automatico: no se registra en la bitacora.
        Auditoria::sinRegistrar(fn () => $registro->update([
            'moneda' => $campos['moneda'],
            'tasa' => $campos['tasa'],
            'monto_usd' => $campos['monto_usd'],
        ]));

        return true;
    }
}
