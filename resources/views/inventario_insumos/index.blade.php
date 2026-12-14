@extends('layouts.layout')
@section('title', 'Inventario')

@section('content')

<x-page-header titulo="Inventario de insumos" subtitulo="Alimento, medicina y herramientas, con su mínimo de existencia.">
    <a href="{{ route('inventario.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar insumo
    </a>
</x-page-header>

<form method="GET" action="{{ route('inventario.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Buscar</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Nombre o categoría" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label" for="f-categoria">Categoría</label>
            <select id="f-categoria" name="categoria" class="form-select">
                <option value="">Todas</option>
                @foreach(['alimento' => 'Alimento', 'medicina' => 'Medicina', 'herramienta' => 'Herramienta', 'otros' => 'Otros'] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('categoria') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Insumo</th>
                    <th>Categoría</th>
                    <th class="numero">Cantidad</th>
                    <th class="numero">Mínimo</th>
                    <th>Ubicación</th>
                    <th>Ingreso</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($insumos as $insumo)
                <tr>
                    <td class="fw-semibold">
                        {{ $insumo->nombre }}
                        @if($insumo->estaBajo())
                            <span class="badge bg-danger ms-1">Stock bajo</span>
                        @endif
                    </td>
                    <td class="small">{{ ucfirst($insumo->categoria ?? '—') }}</td>
                    <td class="numero text-nowrap">{{ $insumo->cantidad }} {{ $insumo->unidad }}</td>
                    <td class="numero text-nowrap">{{ $insumo->minimo ?? '—' }}</td>
                    <td class="small text-muted">{{ $insumo->ubicacion ?: '—' }}</td>
                    <td class="text-nowrap">
                        {{ $insumo->fecha_ingreso ? \App\Support\Formato::fechaHumana($insumo->fecha_ingreso) : '—' }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('inventario.show', $insumo->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('inventario.edit', $insumo->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('inventario.destroy', $insumo->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este insumo?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty mensaje="No hay insumos con esos filtros." icono="boxes-stacked" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $insumos->links() }}</div>

@endsection
