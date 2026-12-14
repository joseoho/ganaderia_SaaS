@extends('layouts.layout')
@section('title', 'Reporte de leche')

@section('content')

<style>
    @media print {
        #sidebarMenu, header.navbar, .no-print { display: none !important; }
        main { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .card { border: 0 !important; box-shadow: none !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
    <div>
        <x-page-header titulo="Reporte de leche" />
        <p class="text-muted mb-0">
            Del {{ \App\Support\Formato::fechaHumana($desde) }} al {{ \App\Support\Formato::fechaHumana($hasta) }}
            @if($cliente !== '')
                · empresa: <strong>{{ $cliente }}</strong>
            @endif
            @if($soloPendientes)
                · solo pendientes de cobro
            @endif
        </p>
    </div>

    <div class="d-flex gap-2 no-print">
        <a href="{{ route('reportes.leche_tanque', ['desde' => now()->startOfMonth()->toDateString(), 'hasta' => now()->toDateString()]) }}"
           class="btn btn-sm btn-outline-secondary">Este mes</a>
        <a href="{{ route('reportes.leche_tanque', ['desde' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'hasta' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}"
           class="btn btn-sm btn-outline-secondary">Mes pasado</a>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimir
        </button>
    </div>
</div>

{{-- Filtros --}}
<form method="GET" action="{{ route('reportes.leche_tanque') }}" class="card shadow-sm p-3 mb-3 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm"
                   value="{{ $desde->toDateString() }}" max="{{ now()->toDateString() }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm"
                   value="{{ $hasta->toDateString() }}" max="{{ now()->toDateString() }}">
        </div>
        @can('dinero.ver')
            <div class="col-12 col-md-3">
                <label class="form-label small mb-1">Empresa que compra</label>
                <select name="cliente" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    @foreach($clientes as $empresa)
                        <option value="{{ $empresa }}" @if($cliente === $empresa) selected @endif>{{ $empresa }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" name="solo_pendientes" value="1"
                           id="solo_pendientes" @if($soloPendientes) checked @endif>
                    <label class="form-check-label small" for="solo_pendientes">
                        Solo entregas pendientes de cobro
                    </label>
                </div>
            </div>
        @endcan
        <div class="col-12 col-md-2">
            <button class="btn btn-sm btn-primary w-100">Aplicar filtros</button>
        </div>
    </div>
</form>

{{-- Producción --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Litros producidos</div>
            <h4 class="mb-0 kpi-valor">{{ number_format($litros, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Para vender (sin autoconsumo)</div>
            <h4 class="mb-0 kpi-valor">{{ number_format($disponibles, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Litros por vaca</div>
            <h4 class="mb-0 kpi-valor">{{ $vacas > 0 ? number_format($litros / $vacas, 2, ',', '.') : '—' }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Días con ordeño anotado</div>
            <h4 class="mb-0 kpi-valor">{{ $diasConOrdeo }}</h4>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><strong>Controles lecheros</strong></div>
            <div class="card-body">
                <p class="mb-1"><strong>{{ $diasControl }}</strong> control(es) · <strong>{{ $controles }}</strong> vacas medidas.</p>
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
                        <div>@include('parciales.monto', ['montos' => $totalesCobrado])</div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Pendiente de cobro</span>
                        <strong class="text-danger">${{ number_format($pendienteCobro, 2, ',', '.') }}</strong>
                        <div>@include('parciales.monto', ['montos' => $totalesPendiente])</div>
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

{{-- Entregas del período (con los filtros aplicados) --}}
@if($puedeVerDinero)
    <div class="card shadow-sm mb-3">
        <div class="card-header d-flex justify-content-between">
            <strong>Entregas del período</strong>
            <span class="text-muted small">{{ $entregas->count() }} entrega(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 table-app">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Empresa</th>
                        <th class="text-end">Litros</th>
                        <th class="text-end">$/L</th>
                        <th class="text-end">Monto</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($entregas as $entrega)
                    <tr>
                        <td>{{ \App\Support\Formato::fechaHumana($entrega->fecha) }}</td>
                        <td>{{ $entrega->cliente }}</td>
                        <td class="text-end">{{ number_format((float) $entrega->litros, 1, ',', '.') }}</td>
                        <td class="text-end">{{ number_format((float) $entrega->precio_litro, 3, ',', '.') }}</td>
                        <td class="text-end">{{ number_format((float) $entrega->monto_total, 2, ',', '.') }}</td>
                        <td>
                            @if($entrega->estaPagada())
                                <span class="badge bg-success">Pagado</span>
                            @else
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No hay entregas con esos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Serie de 6 meses --}}
<div class="card shadow-sm mb-3">
    <div class="card-header"><strong>Últimos 6 meses</strong></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 table-app">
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
    <div class="card-header"><strong>Detalle por día</strong></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 table-app">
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
                <tr><td colspan="6" class="text-center text-muted py-4">Sin ordeños anotados en ese período.</td></tr>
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
