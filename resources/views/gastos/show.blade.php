@extends('layouts.layout')
@section('title', 'Gasto · '.$gasto->categoria)

@section('content')

<x-page-header titulo="Detalle del gasto" :subtitulo="$gasto->categoria">
    <a href="{{ route('gastos.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <a href="{{ route('gastos.edit', $gasto) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar
    </a>
</x-page-header>

<div class="card" style="max-width: 42rem">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8">{{ \App\Support\Formato::fechaHumana($gasto->fecha) }}</dd>

            <dt class="col-sm-4">Categoría</dt>
            <dd class="col-sm-8"><span class="badge bg-light text-dark">{{ $gasto->categoria }}</span></dd>

            <dt class="col-sm-4">Descripción</dt>
            <dd class="col-sm-8">{{ $gasto->descripcion }}</dd>

            <dt class="col-sm-4">Monto</dt>
            <dd class="col-sm-8">
                {{ \App\Support\Moneda::simbolo($gasto->moneda ?? 'USD') }}
                {{ number_format((float) $gasto->monto, 2, ',', '.') }} {{ $gasto->moneda }}
                <div class="mt-1">
                    @include('parciales.monto', ['usd' => (float) ($gasto->monto_usd ?? $gasto->monto), 'fecha' => $gasto->fecha])
                </div>
                @if($gasto->tasa)
                    <div class="small text-muted">Tasa usada: {{ number_format((float) $gasto->tasa, 4, ',', '.') }}</div>
                @endif
            </dd>
        </dl>
    </div>
</div>

@endsection
