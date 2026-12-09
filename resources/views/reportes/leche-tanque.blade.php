@extends('layouts.layout')
@section('title', 'Reporte de leche')

@section('content')

<style>
    @media print {
        #sidebarMenu, header.navbar, .no-print { display: none !important; }
        main { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .card { border: 0 !important; box-shadow: none !important; }
        .col-lg-6, .col-md-3, .col-6 { width: 50% !important; float: left; }
    }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <h2 class="mb-0">Reporte de leche · {{ $mes->locale('es')->translatedFormat('F Y') }}</h2>
    <div class="d-flex gap-2 no-print">
        <form method="GET" action="{{ route('reportes.leche_tanque') }}" class="d-flex gap-2">
            <input type="month" name="mes" class="form-control form-control-sm" value="{{ $mes->format('Y-m') }}"
                   max="{{ now()->format('Y-m') }}" onchange="this.form.submit()">
            <button class="btn btn-sm btn-outline-secondary">Ver mes</button>
        </form>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimir
        </button>
    </div>
</div>
<p class="text-muted"></p>

{{-- Producción --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros producidos</div>
            <h4 class="mb-0">{{ number_format($litros, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Para vender (sin autoconsumo)</div>
            <h4 class="mb-0">{{ number_format($disponibles, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros por vaca (mes)</div>
            <h4 class="mb-0">{{ $vacas > 0 ? number_format($litros / $vacas, 2, ',', '.') : '—' }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Días con ordeño anotado</div>
            <h4 class="mb-0">{{ $diasConOrdeo }}</h4>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><strong>Controles lecheros</strong></div>
            <div class="card-body">
                <p class="mb-1"><strong>{{ $diasControl }}</strong> control(es) en el mes · <strong>{{ $controles }}</strong> vacas medidas.</p>
                <p class="mb-0 text-muted">
                    Promedio en los controles:
                    <strong>{{ $promedioControl !== null ? number_format($promedioControl, 2, ',', '.') : '—' }}</strong> L por vaca.
                </p>
            </div>
        </div>
    </div>

    @if($puedeVerDinero)
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between">
                    <strong>Arrime y cobros</strong>
                    <span class="text-muted small">{{ number_format($entregados, 0, ',', '.') }} L entregados</span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Precio promedio por litro</span>
                        <strong>{{ $precioPromedio !== null ? '$'.number_format($precioPromedio, 3, ',', '.') : '—' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Cobrado</span>
                        <strong class="text-success">${{ number_format($cobrado, 2, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Pendiente de cobro</span>
                        <strong class="text-danger">${{ number_format($pendienteCobro, 2, ',', '.') }}</strong>
                    </div>

                    @php($diferencia = $disponibles - $entregados)
                    <hr>
                    <div class="small">
                        @if(abs($diferencia) < 1)
                            <span class="text-success">El balance cuadra: lo entregado coincide con lo producido.</span>
                        @elseif($diferencia > 0)
                            <span class="text-warning">Faltan {{ number_format($diferencia, 0, ',', '.') }} L por registrar como entrega.</span>
                        @else
                            <span class="text-danger">Se entregaron {{ number_format(abs($diferencia), 0, ',', '.') }} L más de lo producido: revisa los litros.</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Serie de 6 meses --}}
<div class="card shadow-sm mb-3">
    <div class="card-header"><strong>Últimos 6 meses</strong></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mes</th>
                    <th class="text-end">Producido</th>
                    <th class="text-end">Entregado</th>
                    @if($puedeVerDinero)<th class="text-end">Cobrado</th>@endif
                </tr>
            </thead>
            <tbody>
            @foreach($serie as $fila)
                <tr>
                    <td>{{ ucfirst($fila['etiqueta']) }}</td>
                    <td class="text-end">{{ number_format($fila['litros'], 0, ',', '.') }} L</td>
                    <td class="text-end">{{ number_format($fila['entregados'], 0, ',', '.') }} L</td>
                    @if($puedeVerDinero)
                        <td class="text-end">${{ number_format($fila['cobrado'], 2, ',', '.') }}</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Detalle por día --}}
<div class="card shadow-sm">
    <div class="card-header"><strong>Detalle del mes por día</strong></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th class="text-end">Mañana</th>
                    <th class="text-end">Tarde</th>
                    <th class="text-end">Total día</th>
                    <th class="text-end">Vacas</th>
                    <th class="text-end">L/vaca</th>
                </tr>
            </thead>
            <tbody>
            @forelse($porDia as $dia)
                <tr>
                    <td>{{ \App\Support\Formato::fechaHumana($dia['dia']) }}</td>
                    <td class="text-end">{{ $dia['manana'] > 0 ? number_format($dia['manana'], 1, ',', '.') : '—' }}</td>
                    <td class="text-end">{{ $dia['tarde'] > 0 ? number_format($dia['tarde'], 1, ',', '.') : '—' }}</td>
                    <td class="text-end"><strong>{{ number_format($dia['litros'], 1, ',', '.') }}</strong></td>
                    <td class="text-end">{{ $dia['vacas'] ?: '—' }}</td>
                    <td class="text-end">{{ $dia['vacas'] > 0 ? number_format($dia['litros'] / $dia['vacas'], 2, ',', '.') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Sin ordeños anotados en este mes.</td></tr>
            @endforelse
            </tbody>
            @if($porDia->isNotEmpty())
                <tfoot class="table-light">
                    <tr>
                        <th>Total</th>
                        <th class="text-end">{{ number_format($porDia->sum('manana'), 0, ',', '.') }}</th>
                        <th class="text-end">{{ number_format($porDia->sum('tarde'), 0, ',', '.') }}</th>
                        <th class="text-end">{{ number_format($litros, 0, ',', '.') }}</th>
                        <th></th>
                        <th></th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

@endsection
