<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloquea un módulo opcional que la finca tiene apagado.
 *
 * Genealogía y aves existen pero no todas las fincas las usan: el administrador
 * las enciende o apaga en Configuración. Si está apagado, la ruta responde 404
 * (igual que el registro cerrado) y el menú no la muestra.
 *
 * Uso en las rutas: ->middleware('modulo:genealogia')
 */
class ModuloActivo
{
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        $inquilino = $request->user()?->inquilino;

        // Sin finca (operador) no hay módulos que comprobar.
        if ($inquilino !== null && ! $inquilino->tieneModulo($modulo)) {
            abort(404);
        }

        return $next($request);
    }
}
