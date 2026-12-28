<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Un ordeño medido en el tanque: la producción real de todos los días.
 *
 * Una fila por turno (mañana, tarde o único). De aquí salen litros por vaca por
 * día, promedio por turno y la tendencia del mes. El detalle por vaca es el
 * control lechero, que va aparte.
 */
/**
 * @property Carbon $fecha
 * @property string $litros
 * @property string $litros_autoconsumo
 * @property int|null $vacas_ordenadas
 */
class ProduccionTanque extends Model
{
    use Auditable;
    use BelongsToTenant;

    /** @var array<string, string> */
    public const TURNOS = [
        'manana' => 'Mañana',
        'tarde' => 'Tarde',
        'unico' => 'Único (una sola ordeña)',
    ];

    protected $table = 'produccion_tanque';

    protected $fillable = [
        'inquilino_id', 'fecha', 'turno', 'litros', 'vacas_ordenadas',
        'litros_autoconsumo', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'litros' => 'decimal:2',
            'litros_autoconsumo' => 'decimal:2',
            'vacas_ordenadas' => 'integer',
        ];
    }

    /** Litros que quedan para vender después de apartar el autoconsumo. */
    public function litrosDisponibles(): float
    {
        return max(0, (float) $this->litros - (float) $this->litros_autoconsumo);
    }

    /** Litros por vaca en este turno; null si no se anotaron las vacas. */
    public function litrosPorVaca(): ?float
    {
        $vacas = (int) $this->vacas_ordenadas;

        return $vacas > 0 ? round((float) $this->litros / $vacas, 2) : null;
    }

    public function etiquetaTurno(): string
    {
        return self::TURNOS[$this->turno] ?? $this->turno;
    }
}
