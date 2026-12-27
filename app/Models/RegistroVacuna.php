<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroVacuna extends Model
{
    use Auditable;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'registro_vacunas';

    protected $fillable = [
        'inquilino_id',
        'animal_id',
        'vacuna_id',
        'nombre',
        'lote',
        'proveedor',
        'via',
        'fecha_aplicacion',
        'dosis',
        'proxima_dosis',
        'observaciones'];

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsto(Animal::class, 'animal_id');
    }

    /** @return BelongsTo<Vacuna, $this> */
    public function vacuna(): BelongsTo
    {
        return $this->belongsto(Vacuna::class, 'vacuna_id');
    }

    /** @return BelongsTo<Inquilino, $this> */
    public function inquilino(): BelongsTo
    {
        return $this->belongsto(Inquilino::class, 'inquilino_id');
    }

    /**
     * Tipos de dato, derivados del esquema real (Fase 4).
     *
     * Sin esto Eloquent devuelve las fechas como cadena, lo que hace
     * fragiles las comparaciones y el formateo. Ojo: las vistas que pintan
     * una fecha dentro de un <input type="date"> deben formatearla con
     * ->format('Y-m-d'), o el navegador mostrara el campo vacio.
     */
    protected function casts(): array
    {
        return [
            'dosis' => 'decimal:2',
            'fecha_aplicacion' => 'date',
            'proxima_dosis' => 'date',
        ];
    }
}
