@extends('layouts.layout')
@section('title', 'Movilizaciones')

@section('content')

<x-page-header titulo="Movilizaciones" subtitulo="Entradas y salidas de animales entre potreros o fincas.">
    <a href="{{ route('movilizaciones.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar movilización
    </a>
</x-page-header>

<form method="GET" action="{{ route('movilizaciones.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Animal</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código del animal" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('movilizaciones.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Animal</th>
                    <th>Tipo</th>
                    <th>Origen</th>
                    <th>Destino</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($movilizaciones as $m)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($m->fecha) }}</td>
                    <td class="fw-semibold">{{ $m->animal?->codigo_interno ?? '—' }}</td>
                    <td>{{ ucfirst($m->tipo) }}</td>
                    <td>{{ $m->origen ?: '—' }}</td>
                    <td>{{ $m->destino ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('movilizaciones.show', $m->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('movilizaciones.edit', $m->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('movilizaciones.destroy', $m->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar esta movilización?')">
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
                        <x-empty mensaje="No hay movilizaciones con esos filtros." icono="truck-fast" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $movilizaciones->links() }}</div>

@endsection
