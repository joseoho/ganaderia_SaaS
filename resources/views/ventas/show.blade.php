@extends('layouts.layout')
@section('title', 'Venta · '.$venta->cliente)

@section('content')

<x-page-header titulo="Detalle de venta" :subtitulo="$venta->cliente">
    <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <a href="{{ route('ventas.edit', $venta) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar
    </a>
</x-page-header>

<div class="card" style="max-width: 42rem">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Fecha</dt>
            <dd class="col-sm-8">{{ \App\Support\Formato::fechaHumana($venta->fecha) }}</dd>

            <dt class="col-sm-4">Cliente</dt>
            <dd class="col-sm-8">{{ $venta->cliente }}</dd>

            <dt class="col-sm-4">Descripción</dt>
            <dd class="col-sm-8">{{ $venta->descripcion }}</dd>

            @if($venta->cantidad !== null)
                <dt class="col-sm-4">Cantidad</dt>
                <dd class="col-sm-8">
                    {{ number_format((float) $venta->cantidad, 2, ',', '.') }} {{ $venta->unidad }}
                    @if($venta->precio_unitario !== null)
                        <span class="text-muted">× {{ number_format((float) $venta->precio_unitario, 2, ',', '.') }}</span>
                    @endif
                </dd>
            @endif

            <dt class="col-sm-4">Monto</dt>
            <dd class="col-sm-8">
                {{ \App\Support\Moneda::simbolo($venta->moneda ?? 'USD') }}
                {{ number_format((float) $venta->monto_total, 2, ',', '.') }} {{ $venta->moneda }}
                <div class="mt-1">
                    @include('parciales.monto', ['usd' => (float) ($venta->monto_usd ?? $venta->monto_total), 'fecha' => $venta->fecha])
                </div>
                @if($venta->tasa)
                    <div class="small text-muted">Tasa usada: {{ number_format((float) $venta->tasa, 4, ',', '.') }}</div>
                @endif
            </dd>
        </dl>
    </div>
</div>

@endsection
