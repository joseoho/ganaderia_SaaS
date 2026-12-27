<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesion de una cuenta desactivada.
 *
 * Desactivar a alguien le impedia volver a entrar, pero la sesion que ya tenia
 * abierta seguia sirviendo hasta que expirara. Esto la corta en la siguiente
 * peticion: se hace logout, se invalida la sesion y se le manda al login con un
 * aviso. Va justo despues de `auth` en las rutas protegidas.
 */
class AsegurarUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();

        if ($usuario !== null && ! $usuario->estaActivo()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Esta cuenta fue desactivada. Ya no tienes acceso.',
            ]);
        }

        return $next($request);
    }
}
