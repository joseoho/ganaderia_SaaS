@extends('layouts.layout')
@section('title', 'Palpados')

@section('content')

<h2 class="mb-1">Palpados</h2>
<p class="text-muted">
    Cada 2 o 3 meses el veterinario palpa y se anota el resultado. De aquí sale la fecha probable de
    parto, y con ella los avisos de destete y de cuándo dejar de ordeñar (7 meses de preñez).
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Animal</th>
                            <th>Resultado</th>
                            <th>Parto probable</th>
                            <th>Dejar de ordeñar</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($palpados as $palpado)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($palpado->fecha) }}</td>
                            <td>{{ $palpado->animal?->codigo_interno }}</td>
                            <td>
                                @if($palpado->estaPrenada())
                                    <span class="badge bg-success">{{ $palpado->resumen }}</span>
                                @else
                                    <span class="badge bg-secondary">Vacía</span>
                                @endif
                            </td>
                            <td>{{ $palpado->fecha_probable_parto ? \App\Support\Formato::fechaHumana($palpado->fecha_probable_parto) : '—' }}</td>
                            <td>{{ $palpado->fechaDejarDeOrdenar() ? \App\Support\Formato::fechaHumana($palpado->fechaDejarDeOrdenar()) : '—' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('palpados.destroy', $palpado) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay palpados registrados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm p-3">
            <h5 class="mb-3">Registrar palpado</h5>
            <form method="POST" action="{{ route('palpados.store') }}">
                @csrf

                <div class="mb-2">
                    <label class="form-label fw-bold">Animal</label>
                    <select name="animal_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                        @foreach($animales as $animal)
                            <option value="{{ $animal->id }}" @if((string) old('animal_id') === (string) $animal->id) selected @endif>
                                {{ $animal->codigo_interno }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha', now()->toDateString()) }}" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Resultado</label>
                    <select name="resultado" class="form-select" required>
                        <option value="prenada" @if(old('resultado') === 'prenada') selected @endif>Preñada</option>
                        <option value="vacia" @if(old('resultado') === 'vacia') selected @endif>Vacía</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label">Meses de preñez (si está preñada)</label>
                    <input type="number" name="meses_prenez" class="form-control" min="0" max="9"
                           value="{{ old('meses_prenez') }}">
                    <small class="text-muted">La fecha de parto se calcula sola (283 días de gestación).</small>
                </div>

                <div class="mb-2">
                    <label class="form-label">Veterinario</label>
                    <input type="text" name="veterinario" class="form-control" maxlength="80" value="{{ old('veterinario') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Observaciones</label>
                    <textarea name="observaciones" class="form-control" rows="2" maxlength="500">{{ old('observaciones') }}</textarea>
                </div>

                <button class="btn btn-success w-100">Guardar palpado</button>
            </form>
        </div>
    </div>
</div>

@endsection
