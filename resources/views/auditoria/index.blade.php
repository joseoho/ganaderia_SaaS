@extends('layouts.layout')
@section('title', 'Auditoría')

@section('content')

<x-page-header titulo="Auditoría"
    subtitulo="Quién creó, cambió o borró cada registro de la finca. Las fechas y montos son los que quedaron guardados." />

<form method="GET" action="{{ route('auditoria.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label class="form-label" for="a-q">Buscar</label>
            <input id="a-q" type="text" name="q" class="form-control"
                   placeholder="Descripción, módulo o usuario" value="{{ request('q') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="a-accion">Acción</label>
            <select id="a-accion" name="accion" class="form-select">
                <option value="">Todas</option>
                @foreach(['creado' => 'Creado', 'actualizado' => 'Actualizado', 'eliminado' => 'Eliminado'] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('accion') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="a-modelo">Módulo</label>
            <select id="a-modelo" name="modelo" class="form-select">
                <option value="">Todos</option>
                @foreach($modelos as $nombre)
                    <option value="{{ $nombre }}" @if(request('modelo') === $nombre) selected @endif>{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="a-usuario">Usuario</label>
            <select id="a-usuario" name="usuario" class="form-select">
                <option value="">Todos</option>
                @foreach($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @if((string) request('usuario') === (string) $usuario->id) selected @endif>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="a-desde">Desde</label>
            <input id="a-desde" type="date" name="desde" class="form-control" value="{{ request('desde') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="a-hasta">Hasta</label>
            <input id="a-hasta" type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('auditoria.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                <i class="fas fa-eraser"></i>
            </a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-app align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Usuario</th>
                    <th>Acción</th>
                    <th>Registro</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            @forelse($registros as $registro)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHora($registro->created_at) }}</td>
                    <td>
                        {{ $registro->usuario_nombre ?: 'Sistema' }}
                        @if($registro->ip)
                            <div class="small text-muted">{{ $registro->ip }}</div>
                        @endif
                    </td>
                    <td>
                        @php
                            $color = match ($registro->accion) {
                                'creado' => 'bg-success',
                                'eliminado' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                        @endphp
                        <span class="badge {{ $color }}">{{ ucfirst($registro->accion) }}</span>
                    </td>
                    <td>
                        <span class="fw-semibold">{{ $registro->modelo }}</span>
                        @if($registro->descripcion)
                            <div class="small text-muted">{{ $registro->descripcion }}</div>
                        @endif
                        @if($registro->modelo_id)
                            <div class="small text-muted">#{{ $registro->modelo_id }}</div>
                        @endif
                    </td>
                    <td>
                        @if(is_array($registro->cambios) && count($registro->cambios) > 0)
                            <details>
                                <summary class="small text-muted">
                                    {{ $registro->accion === 'actualizado' ? 'Ver cambios' : 'Ver datos' }}
                                    ({{ count($registro->cambios) }})
                                </summary>
                                <ul class="list-unstyled small mb-0 mt-1">
                                    @foreach($registro->cambios as $campo => $cambio)
                                        @if(is_array($cambio) && array_key_exists('antes', $cambio))
                                            <li>
                                                <code>{{ $campo }}</code>:
                                                {{ $cambio['antes'] === null ? '—' : \Illuminate\Support\Str::limit((string) $cambio['antes'], 60) }}
                                                →
                                                {{ $cambio['despues'] === null ? '—' : \Illuminate\Support\Str::limit((string) $cambio['despues'], 60) }}
                                            </li>
                                        @else
                                            <li>
                                                <code>{{ $campo }}</code>:
                                                {{ $cambio === null ? '—' : \Illuminate\Support\Str::limit((string) $cambio, 80) }}
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty mensaje="No hay registros de auditoría con esos filtros." icono="clock-rotate-left" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $registros->links() }}</div>

@endsection
