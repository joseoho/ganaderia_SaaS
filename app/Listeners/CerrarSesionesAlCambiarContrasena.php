<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\SesionesDeUsuario;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Cambiar la contrasena por el flujo de recuperacion cierra las sesiones que
 * esa persona tuviera abiertas en otros dispositivos.
 *
 * El trait de Laravel ya rota el token de "recordarme"; aqui se borran las
 * sesiones guardadas en la base. Con otros drivers, `auth.session` las cierra
 * en su siguiente peticion.
 */
class CerrarSesionesAlCambiarContrasena
{
    public function handle(PasswordReset $evento): void
    {
        if ($evento->user instanceof User) {
            SesionesDeUsuario::cerrar($evento->user);
        }
    }
}
