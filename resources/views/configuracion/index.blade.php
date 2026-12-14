@extends('layouts.layout')
@section('title', 'Configuración de la finca')

@section('content')

<x-page-header titulo="Configuración de la finca" />

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm p-3 mb-3" style="max-width: 46rem">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <strong>Tasas de cambio</strong>
            <div class="text-muted small">Con qué tasa se valoriza en dólares cada movimiento.</div>
        </div>
        <a href="{{ route('tasas.index') }}" class="btn btn-sm btn-outline-primary">Administrar</a>
    </div>
</div>

<div class="card shadow-sm p-4" style="max-width: 46rem">
    <p class="text-muted">
        Enciende solo los módulos que esta finca use. Los que estén apagados desaparecen del menú
        (el módulo sigue instalado y se puede volver a encender cuando quieras; los datos no se borran).
    </p>

    <form method="POST" action="{{ route('configuracion.actualizar') }}">
        @csrf
        @method('PUT')

        @foreach($modulos as $clave => $etiqueta)
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="mod-{{ $clave }}"
                       name="{{ $clave }}" value="1"
                       @if($inquilino->tieneModulo($clave)) checked @endif>
                <label class="form-check-label" for="mod-{{ $clave }}">{{ $etiqueta }}</label>
            </div>
        @endforeach

        <button class="btn btn-primary">Guardar configuración</button>
    </form>
</div>

@endsection
