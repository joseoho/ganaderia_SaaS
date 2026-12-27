<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cierre de sesiones abiertas de una persona.
 *
 * Se usa al desactivar una cuenta y al cambiarle la contrasena: los dos casos
 * tienen que dejar de servir en cualquier dispositivo. Se rota el token de
 * "recordarme" (invalida la cookie guardada) y, si las sesiones viven en la
 * base, se borran sus filas. Con otros drivers de sesion, el middleware
 * `auth.session` (AuthenticateSession de Laravel) las cierra en la siguiente
 * peticion porque el hash de la contrasena ya no coincide.
 */
final class SesionesDeUsuario
{
    /**
     * Rota el token de "recordarme", guarda el usuario y borra sus sesiones.
     */
    public static function cerrar(User $usuario): void
    {
        $usuario->setRememberToken(Str::random(60));
        $usuario->save();

        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $usuario->getKey())
            ->delete();
    }
}
