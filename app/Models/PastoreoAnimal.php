<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un animal dentro de un negocio de pastoreo, con su peso de entrada y de salida.
 *
 * La ganancia del negocio se calcula por animal: kilos ganados entre la entrega y
 * la salida.
 */
class PastoreoAnimal extends Model
{
    use Auditable;
    use BelongsToTenant;

    public const VUELVE = 'vuelve';

    public const VENDIDO = 'vendido';

    /** @var array<string, string> */
    public const RESULTADOS = [
        self::VUELVE => 'Vuelve a la finca',
        self::VENDIDO => 'Se vendió',
    ];

    protected $table = 'pastoreo_animales';

    protected $fillable = [
        'inquilino_id', 'pastoreo_id', 'animal_id', 'peso_inicial', 'valor_inicial',
        'peso_final', 'fecha_salida', 'resultado',
    ];

    protected function casts(): array
    {
        return [
            'peso_inicial' => 'decimal:2',
            'peso_final' => 'decimal:2',
            'valor_inicial' => 'decimal:2',
            'fecha_salida' => 'date',
        ];
    }

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /** @return BelongsTo<Pastoreo, $this> */
    public function pastoreo(): BelongsTo
    {
        return $this->belongsTo(Pastoreo::class);
    }

    public function kilosGanados(): ?float
    {
        if ($this->peso_final === null) {
            return null;
        }

        return round((float) $this->peso_final - (float) $this->peso_inicial, 2);
    }

    public function tieneSalida(): bool
    {
        return $this->peso_final !== null;
    }
}
