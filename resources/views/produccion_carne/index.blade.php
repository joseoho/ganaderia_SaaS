@extends('layouts.layout')
@section('title', 'Producción de carne')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Producción de carne" />
    <a href="{{ route('produccion.create') }}" class="btn btn-success">Registrar pesaje</a>
</div>
<p class="text-muted">
    Pesajes por animal. La ganancia diaria (GDP) se calcula comparando con el pesaje anterior; al cargar
    pesajes atrasados o corregir uno, se recalcula toda la cadena del animal.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

{{-- Filtros --}}
<form method="GET" action="{{ route('produccion.index') }}" class="card shadow-sm p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1">Animal</label>
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="Código interno" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Lote</label>
            <select name="lote" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($lotes as $lote)
                    <option value="{{ $lote->id }}" @if((string) request('lote') === (string) $lote->id) selected @endif>
                        {{ $lote->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Tipo</label>
            <select name="tipo_pesaje" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($tipos as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('tipo_pesaje') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="{{ request('desde') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="{{ request('hasta') }}">
        </div>
        <div class="col-6 col-md-1 d-grid">
            <button class="btn btn-sm btn-primary">Filtrar</button>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-app">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Animal</th>
                    <th>Tipo</th>
                    <th class="text-end">Peso</th>
                    <th class="text-end">Anterior</th>
                    <th class="text-end">GDP</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($producciones as $p)
                <tr>
                    <td>{{ \App\Support\Formato::fechaHumana($p->fecha) }}</td>
                    <td>{{ $p->animal?->codigo_interno ?? '—' }}</td>
                    <td class="small">{{ \App\Support\CatalogoAnimal::TIPOS_PESAJE[$p->tipo_pesaje] ?? ($p->tipo_pesaje ?? '—') }}</td>
                    <td class="text-end">{{ number_format((float) $p->peso, 2, ',', '.') }} kg</td>
                    <td class="text-end">{{ $p->peso_anterior !== null ? number_format((float) $p->peso_anterior, 2, ',', '.') : '—' }}</td>
                    <td class="text-end">
                        @if($p->ganancia_diaria === null)
                            <span class="text-muted">—</span>
                        @elseif((float) $p->ganancia_diaria < 0)
                            <span class="badge bg-danger">{{ number_format((float) $p->ganancia_diaria, 2, ',', '.') }} kg/d</span>
                        @else
                            {{ number_format((float) $p->ganancia_diaria, 2, ',', '.') }} kg/d
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('produccion.show', $p->id) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        <a href="{{ route('produccion.edit', $p->id) }}" class="btn btn-sm btn-outline-warning">Editar</a>
                        <form action="{{ route('produccion.destroy', $p->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este pesaje? Se recalcula la ganancia del animal.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No hay pesajes con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $producciones->links() }}</div>

@endsection
