<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Un movimiento del libro único: dinero que entra o sale.
 *
 * Puede nacer de una compra, una venta, un gasto o el arrime (entonces lleva
 * `origen` y `origen_id` para rastrearlo y no duplicarlo), o cargarse a mano.
 */
class Movimiento extends Model
{
    use BelongsToTenant;

    public const INGRESO = 'ingreso';

    public const EGRESO = 'egreso';

    /** @var array<string, string> */
    public const TIPOS = [
        self::INGRESO => 'Ingreso',
        self::EGRESO => 'Egreso',
    ];

    /** @var array<string, string> */
    public const ORIGENES = [
        'compra' => 'Compra',
        'venta' => 'Venta',
        'gasto' => 'Gasto',
        'arrime' => 'Arrime de leche',
        'manual' => 'Cargado a mano',
    ];

    protected $table = 'movimientos';

    protected $fillable = [
        'inquilino_id', 'tipo', 'categoria', 'contraparte', 'descripcion', 'fecha',
        'moneda', 'tasa', 'monto', 'monto_usd', 'origen', 'origen_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tasa' => 'decimal:4',
            'monto' => 'decimal:2',
            'monto_usd' => 'decimal:2',
        ];
    }

    public function esIngreso(): bool
    {
        return $this->tipo === self::INGRESO;
    }

    public function esManual(): bool
    {
        return $this->origen === 'manual';
    }
}
