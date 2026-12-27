<?php

namespace App\Models\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

/**
 * Deja constancia en la bitacora de cada creacion, cambio o borrado.
 *
 * Se usa en los modelos de negocio. Los cambios hechos por procesos masivos
 * (recalcular pesajes o montos) se envuelven con Auditoria::sinRegistrar() para
 * no llenar la bitacora de filas del sistema.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $modelo): void {
            Auditoria::registrar('creado', $modelo, Auditoria::datosDe($modelo));
        });

        static::updated(function (Model $modelo): void {
            $cambios = Auditoria::cambiosDe($modelo);

            if ($cambios !== []) {
                Auditoria::registrar('actualizado', $modelo, $cambios);
            }
        });

        static::deleted(function (Model $modelo): void {
            Auditoria::registrar('eliminado', $modelo, Auditoria::datosDe($modelo));
        });
    }
}
