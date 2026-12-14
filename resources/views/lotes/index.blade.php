@extends('layouts.layout')
@section('title', 'Lotes de animales')

@section('content')

<x-page-header titulo="Lotes de animales" />

<p class="text-muted">
    Los lotes son la forma de manejar la finca por grupos: vacas de ordeño, escoteras, becerros en
    vaquera, levante y descarte. Cada animal conserva su ficha y además pertenece a un lote.
</p>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-app">
                    <thead class="table-light">
                        <tr>
                            <th>Lote</th>
                            <th>Tipo</th>
                            <th class="text-center">Animales</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($lotes as $lote)
                        <tr>
                            <td>
                                {{ $lote->nombre }}
                                @if($lote->notas)<div class="small text-muted">{{ $lote->notas }}</div>@endif
                            </td>
                            <td class="small">{{ \App\Support\CatalogoAnimal::TIPOS_LOTE[$lote->tipo] ?? $lote->tipo }}</td>
                            <td class="text-center">{{ $lote->animales_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('animales.index', ['lote' => $lote->id]) }}" class="btn btn-sm btn-outline-secondary">
                                    Ver animales
                                </a>
                                <form method="POST" action="{{ route('lotes.destroy', $lote) }}" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar el lote {{ $lote->nombre }}? Los animales quedan sin lote.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Todavía no hay lotes. Crea el primero a la derecha.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card shadow-sm p-4">
            <h5 class="mb-3">Nuevo lote</h5>
            <form method="POST" action="{{ route('lotes.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-bold">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="80"
                           value="{{ old('nombre') }}" placeholder="Ordeño 1, Vaquera, Levante…" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Tipo</label>
                    <select name="tipo" class="form-select" required>
                        @foreach($tipos as $valor => $etiqueta)
                            <option value="{{ $valor }}" @if(old('tipo') === $valor) selected @endif>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notas (opcional)</label>
                    <input type="text" name="notas" class="form-control" maxlength="255" value="{{ old('notas') }}">
                </div>

                <button class="btn btn-success">Crear lote</button>
            </form>
        </div>
    </div>
</div>

@endsection
