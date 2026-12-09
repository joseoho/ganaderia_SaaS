@extends('layouts.layout')
@section('title', 'Control del '.\App\Support\Formato::fechaHumana($fecha))

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <h2 class="mb-0">Control del {{ \App\Support\Formato::fechaHumana($fecha) }}</h2>
    <div class="d-flex gap-2">
        <a href="{{ route('leche.control.crear', ['fecha' => $fecha->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
            Corregir este control
        </a>
        <a href="{{ route('leche.control.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Vacas medidas</div>
            <h4 class="mb-0">{{ $filas->count() }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros totales</div>
            <h4 class="mb-0">{{ number_format($total, 1, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Promedio por vaca</div>
            <h4 class="mb-0">{{ number_format($promedio, 2, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Control anterior</div>
            <h4 class="mb-0 small">{{ $anterior ? \App\Support\Formato::fechaHumana($anterior) : '—' }}</h4>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><strong>Detalle por vaca</strong></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Vaca</th>
                    <th class="text-end">Litros</th>
                    <th class="text-end">% del total</th>
                    <th class="text-end">Control anterior</th>
                    <th class="text-end">Variación</th>
                </tr>
            </thead>
            <tbody>
            @foreach($filas as $fila)
                @php
                    $litros = (float) $fila->litros;
                    $previo = isset($previos[$fila->animal_id]) ? (float) $previos[$fila->animal_id] : null;
                    $variacion = ($previo !== null && $previo > 0) ? ($litros - $previo) / $previo * 100 : null;
                @endphp
                <tr>
                    <td>{{ $fila->animal?->codigo_interno ?? '—' }}</td>
                    <td class="text-end">{{ number_format($litros, 1, ',', '.') }}</td>
                    <td class="text-end">{{ $total > 0 ? number_format($litros / $total * 100, 1, ',', '.') : '0' }}%</td>
                    <td class="text-end">{{ $previo !== null ? number_format($previo, 1, ',', '.') : '—' }}</td>
                    <td class="text-end">
                        @if($variacion === null)
                            <span class="text-muted">—</span>
                        @elseif($variacion <= -15)
                            <span class="badge bg-danger">{{ number_format($variacion, 0) }}%</span>
                        @elseif($variacion >= 15)
                            <span class="badge bg-success">+{{ number_format($variacion, 0) }}%</span>
                        @else
                            <span class="text-muted">{{ number_format($variacion, 0) }}%</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Las que caen más de un 15% aparecen en rojo: son las primeras a revisar (ubre, alimentación, cojera).
    </div>
</div>

@endsection
