<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Bitacora de cambios de la finca: quien creo, cambio o borro cada registro.
 *
 * Solo la ve el administrador (`auditoria.ver`). Se filtra siempre por el
 * inquilino del usuario que consulta: cada finca ve unicamente su historia.
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $inquilinoId = Auth::user()->inquilino_id;

        $consulta = Auditoria::query()
            ->where('inquilino_id', $inquilinoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $accion = (string) $request->input('accion', '');
        if ($accion !== '') {
            $consulta->where('accion', $accion);
        }

        $modelo = (string) $request->input('modelo', '');
        if ($modelo !== '') {
            $consulta->where('modelo', $modelo);
        }

        if ($request->filled('usuario')) {
            $consulta->where('usuario_id', $request->integer('usuario'));
        }

        $desde = (string) $request->input('desde', '');
        if ($desde !== '') {
            $consulta->whereDate('created_at', '>=', $desde);
        }

        $hasta = (string) $request->input('hasta', '');
        if ($hasta !== '') {
            $consulta->whereDate('created_at', '<=', $hasta);
        }

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $texto = '%'.$q.'%';
            $consulta->where(function ($sub) use ($texto): void {
                $sub->where('descripcion', 'like', $texto)
                    ->orWhere('modelo', 'like', $texto)
                    ->orWhere('usuario_nombre', 'like', $texto);
            });
        }

        $registros = $consulta->paginate(30)->withQueryString();

        $modelos = Auditoria::query()
            ->where('inquilino_id', $inquilinoId)
            ->distinct()
            ->orderBy('modelo')
            ->pluck('modelo');

        $usuarios = User::query()
            ->where('inquilino_id', $inquilinoId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('auditoria.index', compact('registros', 'modelos', 'usuarios'));
    }
}
