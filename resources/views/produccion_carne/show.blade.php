@extends('layouts.layout')
@section('title', 'Detalle del pesaje')

@section('content')

<x-page-header titulo="Pesaje" :subtitulo="$animal?->codigo_interno">
    <a href="{{ route('produccion.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</x-page-header>

@if($alerta_baja)
    <div class="alert alert-warning">{{ $alerta_baja }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Peso del pesaje</div>
            <h4 class="mb-0 kpi-valor">{{ number_format((float) $produccion->peso, 2, ',', '.') }} kg</h4>
            <div class="small text-muted">{{ \App\Support\Formato::fechaHumana($produccion->fecha) }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Peso anterior</div>
            <h4 class="mb-0 kpi-valor">{{ $produccion->peso_anterior !== null ? number_format((float) $produccion->peso_anterior, 2, ',', '.') : '—' }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">GDP de este intervalo</div>
            <h4 class="mb-0 {{ $produccion->ganancia_diaria !== null && (float) $produccion->ganancia_diaria < 0 ? 'text-danger' : '' }}">
                {{ $produccion->ganancia_diaria !== null ? number_format((float) $produccion->ganancia_diaria, 2, ',', '.') : '—' }}
            </h4>
            <div class="small text-muted">kg por día</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Tipo de pesaje</div>
            <h4 class="mb-0" style="font-size:1.1rem">
                {{ \App\Support\CatalogoAnimal::TIPOS_PESAJE[$produccion->tipo_pesaje] ?? '—' }}
            </h4>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><strong>Resumen del animal</strong></div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1">
                    <span>Peso inicial del historial</span>
                    <strong>{{ $resumen['primero'] !== null ? number_format($resumen['primero'], 2, ',', '.') : '—' }} kg</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Último peso</span>
                    <strong>{{ $resumen['ultimo'] !== null ? number_format($resumen['ultimo'], 2, ',', '.') : '—' }} kg</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Total ganado</span>
                    <strong class="{{ $resumen['kg_ganados'] < 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format($resumen['kg_ganados'], 2, ',', '.') }} kg
                    </strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>GDP promedio ({{ $resumen['dias'] }} días)</span>
                    <strong>{{ $resumen['ganancia_diaria'] !== null ? number_format($resumen['ganancia_diaria'], 2, ',', '.') : '—' }} kg/día</strong>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    Total ganado es peso final − peso inicial. Sumar las ganancias diarias no da kilos:
                    son velocidades, no cantidades.
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><strong>Historial de pesajes</strong></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th class="text-end">Peso</th>
                            <th class="text-end">GDP</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($historial as $h)
                        <tr class="{{ $h->id === $produccion->id ? 'table-warning' : '' }}">
                            <td>{{ \App\Support\Formato::fechaHumana($h->fecha) }}</td>
                            <td class="text-end">{{ number_format((float) $h->peso, 2, ',', '.') }} kg</td>
                            <td class="text-end">{{ $h->ganancia_diaria !== null ? number_format((float) $h->ganancia_diaria, 2, ',', '.') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if($produccion->observaciones)
    <div class="alert alert-light border mt-3 mb-0">
        <strong>Observaciones:</strong> {{ $produccion->observaciones }}
    </div>
@endif

@endsection
