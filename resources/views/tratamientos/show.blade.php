@extends('layouts.layout')
@section('title', 'Tratamiento · '.($tratamiento->animal?->codigo_interno ?? ''))

@section('content')

<x-page-header titulo="Detalle del tratamiento" :subtitulo="$tratamiento->animal?->codigo_interno">
    <a href="{{ route('tratamientos.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <a href="{{ route('tratamientos.edit', $tratamiento) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar
    </a>
</x-page-header>

<div class="card" style="max-width: 42rem">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Animal</dt>
            <dd class="col-sm-8">{{ $tratamiento->animal?->codigo_interno ?? '—' }}</dd>

            <dt class="col-sm-4">Motivo</dt>
            <dd class="col-sm-8">{{ $tratamiento->motivo }}</dd>

            <dt class="col-sm-4">Síntomas</dt>
            <dd class="col-sm-8">{{ $tratamiento->sintomas ?: '—' }}</dd>

            <dt class="col-sm-4">Diagnóstico</dt>
            <dd class="col-sm-8">{{ $tratamiento->diagnostico ?: '—' }}</dd>

            <dt class="col-sm-4">Medicamento</dt>
            <dd class="col-sm-8">
                {{ $tratamiento->medicamento }}
                <div class="small text-muted">
                    {{ $tratamiento->via }}{{ $tratamiento->dosis ? ' · '.$tratamiento->dosis.' ml' : '' }}
                    @if($tratamiento->temperatura) · {{ $tratamiento->temperatura }} °C @endif
                </div>
            </dd>

            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8">{{ \App\Support\Formato::fechaHumana($tratamiento->fecha) }}</dd>

            <dt class="col-sm-4">Fin</dt>
            <dd class="col-sm-8">
                @if($tratamiento->fecha_fin)
                    {{ \App\Support\Formato::fechaHumana($tratamiento->fecha_fin) }}
                @else
                    <span class="badge bg-warning text-dark">En curso</span>
                @endif
            </dd>

            <dt class="col-sm-4">Observaciones</dt>
            <dd class="col-sm-8">{{ $tratamiento->observaciones ?: '—' }}</dd>
        </dl>
    </div>
</div>

@endsection
