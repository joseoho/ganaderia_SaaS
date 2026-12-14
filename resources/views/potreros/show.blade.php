@extends('layouts.layout')
@section('title', 'Potrero '.$potrero->nombre)

@section('content')

<x-page-header titulo="Potrero" :subtitulo="$potrero->nombre">
    <a href="{{ route('potreros.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver a potreros
    </a>
    <a href="{{ route('potreros.edit', $potrero->id) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar potrero
    </a>
</x-page-header>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
    {{-- Columna izquierda: datos, carga y animales --}}
    <div class="col-lg-5">
        <div class="card shadow-sm p-4 mb-3">
            <h5>Información del potrero</h5>
            <p class="mb-1"><strong>Tamaño:</strong> {{ $potrero->tamano }} ha</p>
            <p class="mb-1"><strong>Tipo de pasto:</strong> {{ $potrero->tipo_pasto }}</p>
            <p class="mb-1"><strong>Estado:</strong> {{ ucfirst($potrero->estado ?? '') }}</p>
            <p class="mb-1"><strong>Último ingreso:</strong> {{ \App\Support\Formato::fechaHumana($potrero->fecha_ultimo_ingreso) }}</p>
            <p class="mb-3"><strong>Último descanso:</strong> {{ \App\Support\Formato::fechaHumana($potrero->fecha_ultimo_descanso) }}</p>

            <div class="alert alert-light border mb-3">
                <div class="d-flex justify-content-between">
                    <span>Carga animal</span>
                    <strong>{{ $dentro }} animales dentro</strong>
                </div>
                @if($porHectarea !== null)
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Aproximado por hectárea</span>
                        <span>{{ $porHectarea }} animales/ha</span>
                    </div>
                @endif
            </div>

            <a href="{{ route('potreros.edit', $potrero->id) }}" class="btn btn-warning btn-sm">Editar potrero</a>
        </div>

        <div class="card shadow-sm p-4 mb-3">
            <h5>Animales dentro del potrero</h5>

            @if($animalesDentro->isEmpty())
                <p class="text-muted">No hay animales en este potrero.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach($animalesDentro as $a)
                        <li class="list-group-item px-0">
                            {{ $a->animal?->codigo_interno }} — {{ $a->animal?->raza }}
                            <span class="text-muted float-end small">
                                Entrada: {{ \App\Support\Formato::fechaHumana($a->fecha_entrada) }}
                            </span>
                        </li>
                    @endforeach
                </ul>

                <form action="{{ route('potreros.salida', $potrero->id) }}" method="POST" class="mt-3">
                    @csrf
                    <button class="btn btn-danger btn-sm">Registrar salida de todos</button>
                </form>
            @endif
        </div>

        <div class="card shadow-sm p-4">
            <h5>Asignar animales a este potrero</h5>

            <form action="{{ route('potreros.asignar', $potrero->id) }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Seleccione animales</label>
                    <select name="animales[]" class="form-select" multiple required size="6">
                        @foreach($animalesDisponibles as $animal)
                            <option value="{{ $animal->id }}">
                                {{ $animal->codigo_interno }} — {{ $animal->raza }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Mantén Ctrl (o Cmd) para elegir varios.</small>
                </div>

                <button class="btn btn-primary btn-sm">Asignar</button>
            </form>
        </div>
    </div>

    {{-- Columna derecha: historial de labores y rotaciones --}}
    <div class="col-lg-7">
        <div class="card shadow-sm p-4 mb-3">
            <h5 class="mb-1">Historial de labores</h5>
            <p class="text-muted small">
                Fumigación, arreglo, fertilización y siembra, con insumo y costo. Es el historial completo del potrero.
            </p>

            <div class="table-responsive mb-3">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Labor</th>
                            <th>Insumo</th>
                            <th class="text-end">Costo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($labores as $labor)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($labor->fecha) }}</td>
                            <td>{{ \App\Models\LaborPotrero::TIPOS[$labor->tipo] ?? $labor->tipo }}</td>
                            <td class="small">{{ $labor->insumo ?: '—' }}</td>
                            <td class="text-end">{{ $labor->costo ? '$'.number_format((float) $labor->costo, 2) : '—' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('labores.destroy', $labor) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin labores registradas todavía.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('labores.store', $potrero) }}" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <select name="tipo" class="form-select form-select-sm" required>
                        @foreach(\App\Models\LaborPotrero::TIPOS as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="fecha" class="form-control form-control-sm"
                           value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                </div>
                <div class="col-md-3">
                    <input type="text" name="insumo" class="form-control form-control-sm" placeholder="Insumo">
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" min="0" name="costo" class="form-control form-control-sm" placeholder="Costo">
                </div>
                <div class="col-12">
                    <button class="btn btn-sm btn-success">Registrar labor</button>
                </div>
            </form>
        </div>

        <div class="card shadow-sm p-4">
            <h5 class="mb-1">Historial de rotaciones</h5>
            <p class="text-muted small">Ocupación y descanso del potrero, con la carga animal de cada período.</p>

            @if($rotaciones->isEmpty())
                <p class="text-muted mb-0">No hay rotaciones registradas.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th>Días</th>
                                <th>Carga animal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rotaciones as $r)
                                <tr>
                                    <td>{{ \App\Support\Formato::fechaHumana($r->fecha_entrada) }}</td>
                                    <td>{{ \App\Support\Formato::fechaHumana($r->fecha_salida) }}</td>
                                    <td>{{ $r->dias_ocupacion }}</td>
                                    <td>{{ $r->carga_animal }} animales/ha</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection
