@extends('layouts.layout')
@section('title', 'Nuevo control lechero')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <h2 class="mb-0">Nuevo control lechero</h2>
    <a href="{{ route('leche.control.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
</div>

@if($esCorreccion)
    <div class="alert alert-warning">
        Ese día ya tiene un control: al guardar se <strong>corrige</strong> (no se duplica).
    </div>
@endif
@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('leche.control.store') }}">
    @csrf

    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-3 align-items-end">
            <div>
                <label class="form-label fw-bold mb-1">Fecha del control</label>
                <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                       value="{{ $fecha->toDateString() }}" required>
            </div>
            <div class="small text-muted">
                Se pesa el ordeño completo de todas las vacas en ordeño el mismo día.
            </div>
        </div>
    </div>

    @if($vacas->isEmpty())
        <div class="alert alert-warning">
            No hay vacas en ordeño. Asigna animales a un lote de tipo «Vacas de ordeño» en Lotes,
            o marca su categoría como «Vaca de ordeño».
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <strong>Litros por vaca</strong>
                <span class="text-muted small">{{ $vacas->count() }} vacas en ordeño</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:45%">Vaca</th>
                            <th style="width:25%">Litros en el control</th>
                            <th>Control anterior</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($vacas as $vaca)
                        <tr>
                            <td>{{ $vaca->codigo_interno }}</td>
                            <td>
                                <input type="number" step="0.1" min="0" max="200"
                                       name="litros[{{ $vaca->id }}]" class="form-control form-control-sm"
                                       value="{{ old('litros.'.$vaca->id, $previos[$vaca->id] ?? '') }}"
                                       placeholder="—">
                            </td>
                            <td class="small text-muted">
                                @if(isset($previos[$vaca->id]))
                                    {{ number_format((float) $previos[$vaca->id], 1, ',', '.') }} L
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <button class="btn btn-success">Guardar control</button>
                <span class="small text-muted ms-2">Deja en blanco las vacas que no se midieron.</span>
            </div>
        </div>
    @endif
</form>

@endsection
