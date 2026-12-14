@extends('layouts.layout')
@section('title', 'Gastos')

@section('content')

<x-page-header titulo="Gastos operativos" subtitulo="El costo de operar la finca: nómina, servicios, mantenimiento.">
    <a href="{{ route('exportar', ['tipo' => 'gastos']) }}" class="btn btn-outline-success">
        <i class="fas fa-file-excel me-1"></i> Excel
    </a>
    <a href="{{ route('gastos.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar gasto
    </a>
</x-page-header>

<form method="GET" action="{{ route('gastos.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Buscar</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Categoría o descripción" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="f-desde">Desde</label>
            <input id="f-desde" type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="f-hasta">Hasta</label>
            <input id="f-hasta" type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('gastos.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Categoría</th>
                    <th>Descripción</th>
                    <th class="numero">Monto</th>
                    <th class="numero">En dólares</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($gastos as $gasto)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($gasto->fecha) }}</td>
                    <td><span class="badge bg-light text-dark">{{ $gasto->categoria }}</span></td>
                    <td class="text-muted">{{ \Illuminate\Support\Str::limit($gasto->descripcion, 60) }}</td>
                    <td class="numero text-nowrap">
                        {{ \App\Support\Moneda::simbolo($gasto->moneda ?? 'USD') }}
                        {{ number_format((float) $gasto->monto, 2, ',', '.') }}
                        <div class="small text-muted">{{ $gasto->moneda }}</div>
                    </td>
                    <td class="numero text-nowrap">
                        @include('parciales.monto', ['usd' => (float) ($gasto->monto_usd ?? $gasto->monto), 'fecha' => $gasto->fecha])
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('gastos.show', $gasto->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('gastos.edit', $gasto->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('gastos.destroy', $gasto->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este gasto?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty mensaje="No hay gastos con esos filtros." icono="wallet" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $gastos->links() }}</div>

@endsection
