<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un negocio de ganado «a partir pasto»: el dueño entrega animales a un tercero
 * que los ceba y al final la ganancia se reparte.
 *
 * No es una venta: el animal vuelve o se vende al cerrar. Los animales entregados
 * quedan en estado «en pastoreo» mientras dure el negocio.
 */
class Pastoreo extends Model
{
    use Auditable;
    use BelongsToTenant;

    public const ABIERTO = 'abierto';

    public const CERRADO = 'cerrado';

    public const MODALIDAD_PORCENTAJE = 'porcentaje';

    public const MODALIDAD_PRECIO_KILO = 'precio_kilo';

    /** @var array<string, string> */
    public const MODALIDADES = [
        self::MODALIDAD_PORCENTAJE => 'Porcentaje de la ganancia',
        self::MODALIDAD_PRECIO_KILO => 'Precio por kilo ganado',
    ];

    /** @var array<string, string> */
    public const ESTADOS = [
        self::ABIERTO => 'Abierto',
        self::CERRADO => 'Cerrado',
    ];

    protected $table = 'pastoreos';

    protected $fillable = [
        'inquilino_id', 'tercero', 'telefono', 'fecha_inicio', 'fecha_cierre',
        'modalidad', 'porcentaje_dueno', 'precio_kilo_servicio', 'precio_kilo_cierre',
        'estado', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_cierre' => 'date',
            'porcentaje_dueno' => 'decimal:2',
            'precio_kilo_servicio' => 'decimal:4',
            'precio_kilo_cierre' => 'decimal:4',
        ];
    }

    /** @return HasMany<PastoreoAnimal, $this> */
    public function animales(): HasMany
    {
        return $this->hasMany(PastoreoAnimal::class);
    }

    public function estaAbierto(): bool
    {
        return $this->estado === self::ABIERTO;
    }
}
