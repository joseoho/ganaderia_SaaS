@extends('layouts.layout')
@section('title', 'Nuevo galpón y lote de aves')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Nuevo galpón y lote" />
    <a href="{{ route('aves.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
</div>
<p class="text-muted">
    Se crea el galpón y su primer lote. Después, cada día se anota el parte del lote.
</p>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('aves.store') }}">
    @csrf

    <div class="card shadow-sm mb-3">
        <div class="card-header"><strong>Galpón</strong></div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-5">
                    <label class="form-label fw-bold">Nombre del galpón</label>
                    <input type="text" name="galpon_nombre" class="form-control" maxlength="80"
                           value="{{ old('galpon_nombre') }}" placeholder="Galpón 1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Capacidad (aves)</label>
                    <input type="number" min="1" name="galpon_capacidad" class="form-control" value="{{ old('galpon_capacidad') }}">
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header"><strong>Primer lote</strong></div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Nombre del lote</label>
                    <input type="text" name="nombre" class="form-control" maxlength="80"
                           value="{{ old('nombre') }}" placeholder="Lote 1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tipo</label>
                    <select name="tipo" class="form-select" required>
                        @foreach($tipos as $valor => $etiqueta)
                            <option value="{{ $valor }}" @if(old('tipo', 'postura') === $valor) selected @endif>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Fecha de entrada</label>
                    <input type="date" name="fecha_entrada" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha_entrada', now()->toDateString()) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Aves</label>
                    <input type="number" min="1" name="cantidad_inicial" class="form-control"
                           value="{{ old('cantidad_inicial') }}" placeholder="500" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Notas</label>
                    <input type="text" name="notas" class="form-control" maxlength="255" value="{{ old('notas') }}">
                </div>
            </div>
        </div>
    </div>

    <button class="btn btn-success">Crear galpón y lote</button>
</form>

@endsection
