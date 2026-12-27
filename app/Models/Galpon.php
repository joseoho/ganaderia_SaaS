<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Galpón de aves: el techo donde viven los lotes.
 */
class Galpon extends Model
{
    use Auditable;
    use BelongsToTenant;

    protected $table = 'galpones';

    protected $fillable = ['inquilino_id', 'nombre', 'capacidad', 'notas'];

    /** @return HasMany<LoteAve, $this> */
    public function lotes(): HasMany
    {
        return $this->hasMany(LoteAve::class);
    }
}
