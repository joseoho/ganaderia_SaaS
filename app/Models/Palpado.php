<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Palpado: el control reproductivo que el agrónomo hace cada 2 o 3 meses.
 *
 * De aquí sale la fecha probable de parto, y de ella los dos avisos que pidió:
 * cuándo destetar y cuándo dejar de ordeñar a la vaca preñada (a los 7 meses).
 */
/**
 * @property Carbon $fecha
 * @property Carbon|null $fecha_probable_parto
 * @property Animal|null $animal
 */
class Palpado extends Model
{
    use Auditable;
    use BelongsToTenant;

    /** Días de gestación de una vaca. */
    public const DIAS_GESTACION = 283;

    /** A los 7 meses de preñez se deja de ordeñar y pasa a escotera. */
    public const DIAS_DEJAR_DE_ORDENAR = 213;

    protected $table = 'palpados';

    protected $fillable = [
        'inquilino_id', 'animal_id', 'fecha', 'resultado', 'meses_prenez',
        'fecha_probable_parto', 'veterinario', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_probable_parto' => 'date',
        ];
    }

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function estaPrenada(): bool
    {
        return $this->resultado === 'prenada';
    }

    /**
     * Fecha probable de parto: a la fecha del palpado se le suma lo que falta de
     * los 283 días de gestación, según los meses que el veterinario estimó.
     */
    public static function calcularParto(Carbon $fecha, ?int $meses): ?Carbon
    {
        if ($meses === null || $meses < 0) {
            return null;
        }

        $diasTranscurridos = min((int) round($meses * 30.4), self::DIAS_GESTACION - 1);

        return $fecha->copy()->addDays(self::DIAS_GESTACION - $diasTranscurridos);
    }

    /** Fecha en que hay que dejar de ordeñarla (7 meses de preñez). */
    public function fechaDejarDeOrdenar(): ?Carbon
    {
        if ($this->fecha_probable_parto === null) {
            return null;
        }

        return $this->fecha_probable_parto
            ->copy()
            ->subDays(self::DIAS_GESTACION - self::DIAS_DEJAR_DE_ORDENAR);
    }

    protected function resumen(): Attribute
    {
        return Attribute::get(fn (): string => $this->estaPrenada()
            ? 'Preñada'.($this->meses_prenez ? ' ('.$this->meses_prenez.' meses)' : '')
            : 'Vacía');
    }
}
