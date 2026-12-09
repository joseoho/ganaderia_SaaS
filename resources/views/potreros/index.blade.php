@extends('layouts.layout')
@section('title', 'Mis Potreros')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Potreros</h2>
    <a href="{{ route('potreros.create') }}" class="btn btn-primary">Nuevo Potrero</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
@foreach($potreros as $p)
    @php
        $dentro = (int) $p->animales_dentro;
        $hectareas = (float) $p->tamano;
        $porHectarea = $hectareas > 0 ? round($dentro / $hectareas, 2) : null;
    @endphp
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm mb-3 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h5 class="mb-1">{{ $p->nombre }}</h5>
                    <span class="badge bg-secondary align-self-start">{{ $p->estado }}</span>
                </div>
                <p class="text-muted small mb-2">{{ $p->tamano }} ha · {{ $p->tipo_pasto }}</p>

                <p class="mb-2">
                    <strong>{{ $dentro }}</strong> animales dentro
                    @if($porHectarea !== null)
                        <span class="text-muted small">(≈ {{ $porHectarea }} animales/ha)</span>
                    @endif
                </p>

                <a href="{{ route('potreros.show', $p->id) }}" class="btn btn-info btn-sm mb-3">Ver animales</a>

                <hr class="my-2">

                <h6 class="small text-uppercase text-muted mb-2">Labores</h6>
                @php($susLabores = $labores[$p->id] ?? collect())
                @forelse($susLabores->take(3) as $labor)
                    <div class="d-flex justify-content-between small">
                        <span>
                            {{ \App\Models\LaborPotrero::TIPOS[$labor->tipo] ?? $labor->tipo }}
                            · {{ \App\Support\Formato::fechaHumana($labor->fecha) }}
                        </span>
                        <form method="POST" action="{{ route('labores.destroy', $labor) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link btn-sm p-0 text-danger" title="Eliminar">×</button>
                        </form>
                    </div>
                @empty
                    <p class="small text-muted mb-2">Sin labores registradas.</p>
                @endforelse

                <form method="POST" action="{{ route('labores.store', $p) }}" class="row g-1 mt-2">
                    @csrf
                    <div class="col-6">
                        <select name="tipo" class="form-select form-select-sm" required>
                            @foreach(\App\Models\LaborPotrero::TIPOS as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <input type="date" name="fecha" class="form-control form-control-sm"
                               value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-8">
                        <input type="text" name="insumo" class="form-control form-control-sm" placeholder="Insumo (opcional)">
                    </div>
                    <div class="col-4">
                        <input type="number" step="0.01" min="0" name="costo" class="form-control form-control-sm" placeholder="Costo">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-sm btn-outline-success w-100">Registrar labor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
</div>

@endsection
