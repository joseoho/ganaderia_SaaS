@extends('layouts.layout')
@section('title', 'Vacunas')

@section('content')

<x-page-header titulo="Vacunas aplicadas" subtitulo="Cada dosis con su lote, proveedor y próxima dosis.">
    <a href="{{ route('registro_vacunas.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar vacuna
    </a>
</x-page-header>

<form method="GET" action="{{ route('registro_vacunas.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-search">Animal</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código del animal" value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" for="f-vacuna">Vacuna</label>
            <input id="f-vacuna" type="text" name="vacuna" class="form-control"
                   placeholder="Aftosa, brucelosis…" value="{{ request('vacuna') }}">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="{{ route('registro_vacunas.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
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
                    <th>Vacuna</th>
                    <th>Lote</th>
                    <th>Proveedor</th>
                    <th>Vía</th>
                    <th>Próxima dosis</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($vacunas as $v)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($v->fecha_aplicacion) }}</td>
                    <td class="fw-semibold">{{ $v->animal?->codigo_interno ?? '—' }}</td>
                    <td>{{ $v->nombre }}</td>
                    <td class="small">{{ $v->lote ?: '—' }}</td>
                    <td class="small text-muted">{{ $v->proveedor ?: '—' }}</td>
                    <td class="small">{{ $v->via ?: '—' }}</td>
                    <td class="text-nowrap">
                        @if($v->proxima_dosis)
                            {{ \App\Support\Formato::fechaHumana($v->proxima_dosis) }}
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('registro_vacunas.show', $v->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('registro_vacunas.edit', $v->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('registro_vacunas.destroy', $v->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este registro de vacuna?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-empty mensaje="No hay vacunas registradas con esos filtros." icono="syringe" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $vacunas->links() }}</div>

@endsection
