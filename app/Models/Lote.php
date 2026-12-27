<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un lote de animales: la forma en que se maneja una finca de verdad.
 *
 * Las vacas de ordeño, las escoteras, los becerros en vaquera, el levante y el
 * descarte se manejan por grupo, no uno por uno. El lote agrupa para los
 * informes y para el manejo diario; el animal sigue teniendo su ficha.
 */
class Lote extends Model
{
    use Auditable;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'lotes';

    protected $fillable = ['inquilino_id', 'nombre', 'tipo', 'notas'];

    /** @return HasMany<Animal, $this> */
    public function animales(): HasMany
    {
        return $this->hasMany(Animal::class, 'lote_id');
    }

    /** @return BelongsTo<Inquilino, $this> */
    public function inquilino(): BelongsTo
    {
        return $this->belongsTo(Inquilino::class, 'inquilino_id');
    }
}
