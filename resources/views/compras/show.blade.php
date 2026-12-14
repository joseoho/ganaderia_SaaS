@extends('layouts.layout')
@section('title', 'Compra · '.$compra->proveedor)

@section('content')

<x-page-header titulo="Detalle de compra" :subtitulo="$compra->proveedor">
    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <a href="{{ route('compras.edit', $compra) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar
    </a>
</x-page-header>

<div class="card" style="max-width: 42rem">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8">{{ \App\Support\Formato::fechaHumana($compra->fecha) }}</dd>

            <dt class="col-sm-4">Proveedor</dt>
            <dd class="col-sm-8">{{ $compra->proveedor }}</dd>

            <dt class="col-sm-4">Descripción</dt>
            <dd class="col-sm-8">{{ $compra->descripcion }}</dd>

            <dt class="col-sm-4">Monto</dt>
            <dd class="col-sm-8">
                {{ \App\Support\Moneda::simbolo($compra->moneda ?? 'USD') }}
                {{ number_format((float) $compra->monto_total, 2, ',', '.') }} {{ $compra->moneda }}
                <div class="mt-1">
                    @include('parciales.monto', ['usd' => (float) ($compra->monto_usd ?? $compra->monto_total), 'fecha' => $compra->fecha])
                </div>
                @if($compra->tasa)
                    <div class="small text-muted">Tasa usada: {{ number_format((float) $compra->tasa, 4, ',', '.') }}</div>
                @endif
            </dd>
        </dl>
    </div>
</div>

@endsection
