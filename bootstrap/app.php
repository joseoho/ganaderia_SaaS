<?php

use App\Http\Middleware\AsegurarUsuarioActivo;
use App\Http\Middleware\ModuloActivo;
use App\Http\Middleware\RegistroPublicoAbierto;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SoloAdministradorPuedeBorrar;
use App\Http\Middleware\SuscripcionActiva;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias de middleware. NO se anade al grupo 'web': ese grupo corre
        // antes de 'auth', asi que todavia no habria usuario del que sacar
        // la ganaderia activa. Se aplica en routes/web.php tras 'auth'.
        $middleware->alias([
            'tenant' => ResolveTenant::class,
            // Borrar registros: solo el administrador de la ganaderia. Se aplica
            // en routes/web.php despues de 'auth'.
            'solo-admin' => SoloAdministradorPuedeBorrar::class,
            // Puerta del registro publico (REGISTRO_PUBLICO).
            'registro-abierto' => RegistroPublicoAbierto::class,
            // Sin suscripcion vigente la finca queda en solo lectura.
            'suscripcion' => SuscripcionActiva::class,
            // Modulos opcionales apagados por la finca (genealogia, aves...).
            'modulo' => ModuloActivo::class,
            // Cuenta desactivada: se cierra la sesion que tuviera abierta.
            'usuario-activo' => AsegurarUsuarioActivo::class,
            // Cambio de contrasena: una sesion con el hash viejo se cierra en
            // la siguiente peticion (AuthenticateSession de Laravel).
            'auth.session' => AuthenticateSession::class,
        ]);

        // Detras de un proxy inverso (balanceador, Cloudflare, nginx delante)
        // hay que confiar en las cabeceras X-Forwarded-* para que Laravel
        // detecte HTTPS y genere URLs y cookies seguras correctamente.
        //
        // Es OPT-IN a proposito: si la aplicacion esta expuesta directamente,
        // confiar en cualquier proxy permitiria falsear la IP y el esquema.
        // Se activa definiendo TRUSTED_PROXIES en el .env del servidor.
        $proxies = env('TRUSTED_PROXIES');

        if (! empty($proxies)) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
