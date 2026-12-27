<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parte diario de un lote de aves: huevos, muertes, alimento y peso.
 *
 * Un registro por lote y día; el tipo de lote decide qué campos importan.
 */
class RegistroAve extends Model
{
    use Auditable;
    use BelongsToTenant;

    protected $table = 'registros_aves';

    protected $fillable = [
        'inquilino_id', 'lote_ave_id', 'fecha', 'huevos', 'mortalidad',
        'alimento_kg', 'peso_promedio', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'alimento_kg' => 'decimal:2',
            'peso_promedio' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<LoteAve, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(LoteAve::class, 'lote_ave_id');
    }
}
