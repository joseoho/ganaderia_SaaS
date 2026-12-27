<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parto: fecha, cría, sexo, peso al nacer y destete.
 *
 * El peso al nacer y al destete que pidió el agrónomo se guardan aquí, no en
 * tablas nuevas. Si se indica el código de la cría, el becerro queda además como
 * animal del hato con su ficha.
 */
/**
 * @property \Carbon\Carbon $fecha
 * @property \Carbon\Carbon|null $fecha_destete
 * @property string|null $peso_nacimiento
 * @property string|null $peso_destete
 * @property Animal|null $animal
 */
class Parto extends Model
{
    use Auditable;
    use BelongsToTenant;

    /** Días entre el parto y el destete que se usan para avisar. */
    public const DIAS_PARA_DESTETE = 240;

    protected $table = 'partos';

    protected $fillable = [
        'inquilino_id', 'animal_id', 'fecha', 'cria_codigo', 'cria_sexo',
        'peso_nacimiento', 'fecha_destete', 'peso_destete', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_destete' => 'date',
            'peso_nacimiento' => 'decimal:2',
            'peso_destete' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function estaDestetado(): bool
    {
        return $this->fecha_destete !== null;
    }

    /** Fecha en que toca destetar, si aún no se ha hecho. */
    public function fechaDeDestete(): ?\Carbon\Carbon
    {
        return $this->fecha->copy()->addDays(self::DIAS_PARA_DESTETE);
    }
}
