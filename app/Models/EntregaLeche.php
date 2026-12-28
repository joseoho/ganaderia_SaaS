<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una entrega de leche (arrime) a la empresa que compra.
 *
 * Separa tres cosas que en la finca pasan juntas pero no son lo mismo: los
 * litros entregados, el precio pactado y si ya pagaron. El ingreso se reconoce
 * cuando se marca pagada, no cuando sale el camión.
 */
/**
 * @property Carbon $fecha
 * @property Carbon|null $fecha_pago
 * @property string $litros
 * @property string $precio_litro
 * @property string $monto_total
 */
class EntregaLeche extends Model
{
    use Auditable;
    use BelongsToTenant;

    public const PENDIENTE = 'pendiente';

    public const PAGADO = 'pagado';

    /** @var array<string, string> */
    public const ESTADOS = [
        self::PENDIENTE => 'Pendiente de pago',
        self::PAGADO => 'Pagado',
    ];

    /** @var array<string, string> */
    public const MONEDAS = [
        'USD' => 'Dólares (USD)',
        'VES' => 'Bolívares (VES)',
        'COP' => 'Pesos colombianos (COP)',
    ];

    protected $table = 'entregas_leche';

    protected $fillable = [
        'inquilino_id', 'fecha', 'cliente', 'litros', 'precio_litro', 'moneda',
        'monto_total', 'moneda', 'tasa', 'monto_usd', 'estado', 'fecha_pago', 'referencia', 'notas', 'venta_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_pago' => 'date',
            'litros' => 'decimal:2',
            'precio_litro' => 'decimal:4',
            'monto_total' => 'decimal:2',
            'tasa' => 'decimal:4',
            'monto_usd' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Venta, $this> */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function estaPagada(): bool
    {
        return $this->estado === self::PAGADO;
    }
}
