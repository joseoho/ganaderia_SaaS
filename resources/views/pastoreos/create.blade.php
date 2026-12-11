@extends('layouts.layout')
@section('title', 'Nuevo negocio de pastoreo')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <h2 class="mb-0">Nuevo negocio de pastoreo</h2>
    <a href="{{ route('pastoreos.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
</div>
<p class="text-muted">
    Entrega animales a un tercero con su peso (y valor si lo hay). Al cerrar el negocio se compara el peso
    de salida con el de entrega y se reparte la ganancia según la modalidad elegida.
</p>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('pastoreos.store') }}">
    @csrf

    <div class="card shadow-sm mb-3">
        <div class="card-header"><strong>El negocio</strong></div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tercero (quien ceba)</label>
                    <input type="text" name="tercero" class="form-control" maxlength="120"
                           value="{{ old('tercero') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="telefono" class="form-control" maxlength="40" value="{{ old('telefono') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Fecha de entrega</label>
                    <input type="date" name="fecha_inicio" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha_inicio', now()->toDateString()) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Notas</label>
                    <input type="text" name="notas" class="form-control" maxlength="255" value="{{ old('notas') }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Modalidad de reparto</label>
                    <select name="modalidad" id="modalidad" class="form-select" required>
                        @foreach($modalidades as $valor => $etiqueta)
                            <option value="{{ $valor }}" @if(old('modalidad', 'porcentaje') === $valor) selected @endif>
                                {{ $etiqueta }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">% de la ganancia para el dueño</label>
                    <input type="number" step="0.01" min="0" max="100" name="porcentaje_dueno" class="form-control"
                           value="{{ old('porcentaje_dueno', 50) }}">
                    <small class="text-muted">Para la modalidad por porcentaje.</small>
                </div>
                <div class="col-md-3">
                    <label class="form-label">$ por kilo ganado al cuidador</label>
                    <input type="number" step="0.0001" min="0" name="precio_kilo_servicio" class="form-control"
                           value="{{ old('precio_kilo_servicio') }}">
                    <small class="text-muted">Para la modalidad precio por kilo.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header d-flex justify-content-between">
            <strong>Animales que se entregan</strong>
            <span class="text-muted small">{{ $animales->count() }} disponibles</span>
        </div>
        <div class="card-body">
            @if($animales->isEmpty())
                <div class="alert alert-warning mb-0">
                    No hay animales disponibles: todos están en pastoreo o vendidos.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:45%">Animal</th>
                                <th class="text-end">Peso de entrega (kg)</th>
                                <th class="text-end">Valor (opcional)</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($animales as $animal)
                            <tr>
                                <td>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="elegidos[]"
                                               value="{{ $animal->id }}" id="animal-{{ $animal->id }}"
                                               @if(in_array((string) $animal->id, (array) old('elegidos', []), true)) checked @endif>
                                        <label class="form-check-label" for="animal-{{ $animal->id }}">
                                            {{ $animal->codigo_interno }}
                                            <span class="text-muted small">
                                                ({{ $animal->estado }}{{ $animal->peso_entrada ? ' · '.$animal->peso_entrada.' kg' : '' }})
                                            </span>
                                        </label>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <input type="number" step="0.01" min="1" name="pesos[{{ $animal->id }}]"
                                           class="form-control form-control-sm" style="width:110px; display:inline-block"
                                           value="{{ old('pesos.'.$animal->id) }}" placeholder="kg">
                                </td>
                                <td class="text-end">
                                    <input type="number" step="0.01" min="0" name="valores[{{ $animal->id }}]"
                                           class="form-control form-control-sm" style="width:110px; display:inline-block"
                                           value="{{ old('valores.'.$animal->id) }}" placeholder="$">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mt-2 mb-0">
                    Marca el animal y escribe su peso de entrega. Los que no marques no entran al negocio.
                </p>
            @endif
        </div>
    </div>

    <button class="btn btn-success" @if($animales->isEmpty()) disabled @endif>Crear negocio</button>
</form>

@endsection
