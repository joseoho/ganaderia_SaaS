@extends('layouts.layout')
@section('title', 'Ventas')

@section('content')

<x-page-header titulo="Ventas" subtitulo="Lo que se vende: leche, carne, animales. Con cliente, no es un ingreso suelto.">
    <a href="{{ route('exportar', ['tipo' => 'ventas']) }}" class="btn btn-outline-success">
        <i class="fas fa-file-excel me-1"></i> Excel
    </a>
    <a href="{{ route('ventas.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar venta
    </a>
</x-page-header>

<form method="GET" action="{{ route('ventas.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Buscar</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Cliente o descripción" value="{{ request('search') }}">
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
            <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Cliente</th>
                    <th>Descripción</th>
                    <th class="numero">Cantidad</th>
                    <th class="numero">Monto</th>
                    <th class="numero">En dólares</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($ventas as $venta)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($venta->fecha) }}</td>
                    <td>{{ $venta->cliente }}</td>
                    <td class="text-muted">{{ \Illuminate\Support\Str::limit($venta->descripcion, 55) }}</td>
                    <td class="numero text-nowrap">
                        @if($venta->cantidad !== null)
                            {{ number_format((float) $venta->cantidad, 2, ',', '.') }}
                            <span class="small text-muted">{{ $venta->unidad }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="numero text-nowrap">
                        {{ \App\Support\Moneda::simbolo($venta->moneda ?? 'USD') }}
                        {{ number_format((float) $venta->monto_total, 2, ',', '.') }}
                        <div class="small text-muted">{{ $venta->moneda }}</div>
                    </td>
                    <td class="numero text-nowrap">
                        @include('parciales.monto', ['usd' => (float) ($venta->monto_usd ?? $venta->monto_total), 'fecha' => $venta->fecha])
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('ventas.edit', $venta->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('ventas.destroy', $venta->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar esta venta?')">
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
                        <x-empty mensaje="No hay ventas con esos filtros." icono="cash-register" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $ventas->links() }}</div>

@endsection
