<?php

namespace App\Http\Controllers;

use App\Services\ResumenDiario;
use Illuminate\View\View;

/**
 * Resumen del día con botón para compartirlo por WhatsApp.
 *
 * Se usa desde el celular en el potrero: abre el resumen, toca «Compartir» y se
 * lo manda al dueño o al encargado sin que nadie tenga que copiar cifras.
 */
class ResumenController extends Controller
{
    public function index(ResumenDiario $resumen): View
    {
        $datos = $resumen->delDia();

        return view('resumen.index', [
            'texto' => $datos['texto'],
            'lineas' => $datos['lineas'],
            'whatsapp' => 'https://wa.me/?text='.rawurlencode($datos['texto']),
        ]);
    }
}
