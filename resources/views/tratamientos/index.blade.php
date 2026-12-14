@extends('layouts.layout')
@section('title', 'Tratamientos')

@section('content')

<x-page-header titulo="Tratamientos" subtitulo="Historial clínico de los animales: qué se les dio, por qué y hasta cuándo.">
    <a href="{{ route('tratamientos.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar tratamiento
    </a>
</x-page-header>

<form method="GET" action="{{ route('tratamientos.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Animal</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código del animal" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-motivo">Motivo</label>
            <input id="f-motivo" type="text" name="motivo" class="form-control"
                   placeholder="Mastitis, cojera…" value="{{ request('motivo') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('tratamientos.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Motivo</th>
                    <th>Medicamento</th>
                    <th>Síntomas</th>
                    <th>Hasta</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($tratamientos as $t)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($t->fecha) }}</td>
                    <td class="fw-semibold">{{ $t->animal?->codigo_interno ?? '—' }}</td>
                    <td>{{ $t->motivo }}</td>
                    <td>
                        {{ $t->medicamento }}
                        <div class="small text-muted">{{ $t->via }}{{ $t->dosis ? ' · '.$t->dosis : '' }}</div>
                    </td>
                    <td class="small text-muted">{{ \Illuminate\Support\Str::limit($t->sintomas, 40) ?: '—' }}</td>
                    <td class="text-nowrap">
                        @if($t->fecha_fin)
                            {{ \App\Support\Formato::fechaHumana($t->fecha_fin) }}
                        @else
                            <span class="badge bg-warning text-dark">En curso</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('tratamientos.show', $t->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('tratamientos.edit', $t->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('tratamientos.destroy', $t->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este tratamiento?')">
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
                        <x-empty mensaje="No hay tratamientos con esos filtros." icono="stethoscope" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $tratamientos->links() }}</div>

@endsection
