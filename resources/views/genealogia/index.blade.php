@extends('layouts.layout')
@section('title', 'Genealogía')

@section('content')

<x-page-header titulo="Genealogía" subtitulo="Padre y madre de cada animal, para seguir la genética del hato.">
    <a href="{{ route('genealogia.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar genealogía
    </a>
</x-page-header>

<form method="GET" action="{{ route('genealogia.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Animal</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código del animal" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('genealogia.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Animal</th>
                    <th>Padre</th>
                    <th>Madre</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($genealogias as $g)
                <tr>
                    <td class="fw-semibold">{{ $g->animal?->codigo_interno ?? '—' }}</td>
                    <td>{{ $g->padre?->codigo_interno ?? 'No registrado' }}</td>
                    <td>{{ $g->madre?->codigo_interno ?? 'No registrado' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('genealogia.show', $g->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('genealogia.edit', $g->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('genealogia.destroy', $g->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este registro de genealogía?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <x-empty mensaje="No hay registros de genealogía con esos filtros." icono="sitemap" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $genealogias->links() }}</div>

@endsection
