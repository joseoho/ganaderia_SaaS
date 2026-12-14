@extends('layouts.layout')
@section('title', 'Producción de leche')

@section('content')

<x-page-header titulo="Control lechero por animal" subtitulo="Ordeños por vaca y turno, con su variación respecto al control anterior.">
    <a href="{{ route('produccion_leche.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar ordeño
    </a>
</x-page-header>

<form method="GET" action="{{ route('produccion_leche.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Animal</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código del animal" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('produccion_leche.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Turno</th>
                    <th class="numero">Litros</th>
                    <th class="numero">Variación</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($producciones as $p)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($p->fecha) }}</td>
                    <td class="fw-semibold">{{ $p->animal?->codigo_interno ?? '—' }}</td>
                    <td>{{ ucfirst($p->turno) }}</td>
                    <td class="numero text-nowrap">{{ number_format((float) $p->litros, 2, ',', '.') }} L</td>
                    <td class="numero text-nowrap">
                        @if(! is_null($p->variacion))
                            {{ (float) $p->variacion > 0 ? '+' : '' }}{{ number_format((float) $p->variacion, 2, ',', '.') }} L
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('produccion_leche.show', $p->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('produccion_leche.edit', $p->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('produccion_leche.destroy', $p->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este registro de ordeño?')">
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
                        <x-empty mensaje="No hay ordeños registrados con esos filtros." icono="bucket" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $producciones->links() }}</div>

@endsection
