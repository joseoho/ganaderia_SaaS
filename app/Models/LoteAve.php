<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lote de aves: un grupo que entra junto al galpón y se lleva por partes.
 *
 * De postura (huevos) o de engorde (peso). Las aves no se registran una por una:
 * lo que se anota es el parte diario del lote.
 */
class LoteAve extends Model
{
    use Auditable;
    use BelongsToTenant;

    public const POSTURA = 'postura';

    public const ENGORDE = 'engorde';

    public const ACTIVO = 'activo';

    public const CERRADO = 'cerrado';

    /** @var array<string, string> */
    public const TIPOS = [
        self::POSTURA => 'Postura (huevos)',
        self::ENGORDE => 'Engorde (carne)',
    ];

    protected $table = 'lotes_aves';

    protected $fillable = [
        'inquilino_id', 'galpon_id', 'nombre', 'tipo', 'fecha_entrada',
        'cantidad_inicial', 'fecha_salida', 'estado', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrada' => 'date',
            'fecha_salida' => 'date',
        ];
    }

    /** @return BelongsTo<Galpon, $this> */
    public function galpon(): BelongsTo
    {
        return $this->belongsTo(Galpon::class);
    }

    /** @return HasMany<RegistroAve, $this> */
    public function registros(): HasMany
    {
        return $this->hasMany(RegistroAve::class);
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ACTIVO;
    }

    /** Aves vivas: las que entraron menos las muertes anotadas. */
    public function avesVivas(): int
    {
        return max(0, (int) $this->cantidad_inicial - (int) $this->registros()->sum('mortalidad'));
    }

    public function mortalidadAcumulada(): int
    {
        return (int) $this->registros()->sum('mortalidad');
    }
}
