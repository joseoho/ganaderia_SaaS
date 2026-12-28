<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Labor hecha en un potrero: fumigación, arreglo, fertilización o siembra.
 *
 * Es un historial, no dos fechas sueltas: a un potrero se le hacen labores
 * muchas veces y hay que saber cuándo y con qué.
 */
/**
 * @property Carbon $fecha
 */
class LaborPotrero extends Model
{
    use Auditable;
    use BelongsToTenant;

    /** @var array<string, string> */
    public const TIPOS = [
        'fumigacion' => 'Fumigación',
        'arreglo' => 'Arreglo / reparación',
        'fertilizacion' => 'Fertilización',
        'siembra' => 'Siembra',
    ];

    protected $table = 'labores_potrero';

    protected $fillable = ['inquilino_id', 'potrero_id', 'tipo', 'fecha', 'insumo', 'costo', 'notas'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'costo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Potrero, $this> */
    public function potrero(): BelongsTo
    {
        return $this->belongsTo(Potrero::class);
    }
}
