@extends('layouts.layout')
@section('title', 'Control lechero')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Control lechero" subtitulo="Ordeño del día por vaca, con su control anterior." />
    <a href="{{ route('leche.control.crear') }}" class="btn btn-success">Nuevo control</a>
</div>
<p class="text-muted">
    El pesaje por vaca, 2–4 veces al mes, todas el mismo día en un ordeño completo. Sirve para el
    ranking y para decidir descartes. El día a día se mide en el tanque.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header"><strong>Controles hechos</strong></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th class="text-end">Vacas</th>
                            <th class="text-end">Litros</th>
                            <th class="text-end">L/vaca</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($controles as $control)
                        <tr>
                            <td>
                                <a href="{{ route('leche.control.show', ['fecha' => $control['dia']]) }}">
                                    {{ \App\Support\Formato::fechaHumana($control['dia']) }}
                                </a>
                            </td>
                            <td class="text-end">{{ $control['vacas'] }}</td>
                            <td class="text-end">{{ number_format($control['litros'], 1, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($control['litros'] / max(1, (int) $control['vacas']), 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Todavía no hay controles. Empieza con «Nuevo control».
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm mt-3 p-3">
            <div class="kpi-etiqueta">Vacas en ordeño según lotes</div>
            <h4 class="mb-0 kpi-valor">{{ $vacasEnOrdeno }} vacas</h4>
            <div class="small text-muted">
                Se miden las del lote de ordeño; si no hay lote, las marcadas como vaca de ordeño.
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <strong>Ranking del último control</strong>
                @if($ultimo)
                    <span class="text-muted small">{{ \App\Support\Formato::fechaHumana($ultimo) }}</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Vaca</th>
                            <th class="text-end">Litros</th>
                            <th class="text-end">% del total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @php($totalUltimo = (float) $ranking->sum('litros'))
                    @forelse($ranking as $i => $fila)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $fila->animal?->codigo_interno ?? '—' }}</td>
                            <td class="text-end">{{ number_format((float) $fila->litros, 1, ',', '.') }}</td>
                            <td class="text-end">
                                {{ $totalUltimo > 0 ? number_format((float) $fila->litros / $totalUltimo * 100, 1, ',', '.') : '0' }}%
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Sin control todavía.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($ranking->isNotEmpty())
                <div class="card-footer small text-muted">
                    Las de arriba son las que más producen; las de abajo, las candidatas a revisión.
                    El promedio del control fue {{ number_format((float) $promedioUltimo, 2, ',', '.') }} L por vaca.
                </div>
            @endif
        </div>
    </div>
</div>

@endsection
