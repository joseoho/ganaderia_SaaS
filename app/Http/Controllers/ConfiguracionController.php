<?php

namespace App\Http\Controllers;

use App\Models\Inquilino;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Configuración de la finca: qué módulos opcionales se usan.
 *
 * El agrónomo lo dijo claro: la genealogía solo la necesitan las fincas que
 * trabajan genética, y las aves no las tiene todo el mundo. En vez de mantener
 * pantallas que nadie abre, se encienden y se apagan por finca.
 *
 * Solo el administrador: cambiar esto altera lo que ve todo el equipo.
 */
class ConfiguracionController extends Controller
{
    public function index(): View
    {
        $inquilino = Auth::user()->inquilino;
        abort_if($inquilino === null, 404);

        return view('configuracion.index', [
            'inquilino' => $inquilino,
            'modulos' => Inquilino::MODULOS_ETIQUETAS,
        ]);
    }

    public function actualizar(Request $request): RedirectResponse
    {
        $inquilino = Auth::user()->inquilino;
        abort_if($inquilino === null, 404);

        $cambios = [];
        foreach (array_keys(Inquilino::MODULOS_ETIQUETAS) as $clave) {
            $cambios[$clave] = $request->boolean($clave);
        }

        $inquilino->configurarModulos($cambios);

        return back()->with('success', 'Configuración guardada. Los módulos apagados dejan de aparecer en el menú.');
    }
}
