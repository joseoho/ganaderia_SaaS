@extends('layouts.layout')
@section('title', 'Dashboard')

@section('content')
<x-page-header titulo="Dashboard general" subtitulo="Lo importante de la finca de un vistazo." />

{{-- Bloque HOY: lo mismo que sale en el resumen del día. --}}
<div class="seccion-titulo">Hoy</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Litros ordeñados" :valor="number_format($litrosHoy, 0, ',', '.').' L'" :pista="$pistaHoy" />
    </div>
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Litros por vaca" :valor="$litrosPorVaca !== null ? number_format($litrosPorVaca, 2, ',', '.') : '—'"
               :pista="$vacasOrdenadasHoy > 0 ? number_format($vacasOrdenadasHoy, 0, ',', '.').' vacas ordenadas' : 'Sin ordeño hoy'" />
    </div>
    @can('dinero.ver')
        <div class="col-6 col-md-3">
            <x-kpi etiqueta="Leche por cobrar" :valor="'$'.number_format($pendienteUsd, 2, ',', '.')"
                   :pista="$pendienteUsd > 0 ? 'Entregas de arrime sin cobrar' : 'Nada pendiente de cobro'">
                @include('parciales.monto', ['montos' => $pendienteCobro])
            </x-kpi>
        </div>
    @endcan
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Destetes pendientes" :valor="$destetesPendientes"
               :pista="$destetesPendientes === 0 ? 'Al día' : 'Crias listas para destetar'" />
    </div>
</div>

{{-- Bloque EL HATO: foto del inventario vivo. --}}
<div class="seccion-titulo">El hato</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Animales activos" :valor="$animalesActivos" />
    </div>
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Vacas en ordeño" :valor="$vacasOrdeno" />
    </div>
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Animales por hectárea" :valor="$cargaAnimal !== null ? number_format($cargaAnimal, 2, ',', '.') : '—'"
               pista="Según potreros y animales dentro" />
    </div>
    <div class="col-6 col-md-3">
        <x-kpi etiqueta="Preñez (90 días)" :valor="$prenez !== null ? $prenez.' %' : '—'"
               pista="Últimos palpados" />
    </div>
</div>

{{-- Bloque REQUIERE TU ATENCIÓN: lo que hay que resolver, con enlace a donde se hace. --}}
<div class="seccion-titulo">Requiere tu atención</div>
<div class="card mb-4">
    @if(count($atencion) === 0)
        <div class="card-body d-flex align-items-center gap-2 text-success">
            <i class="fas fa-circle-check"></i>
            <span>Todo al día: no hay pendientes que atender.</span>
        </div>
    @else
        <ul class="list-group list-group-flush">
            @foreach($atencion as $aviso)
                <li class="list-group-item d-flex flex-wrap align-items-center gap-2 justify-content-between">
                    <span class="d-flex align-items-center gap-2">
                        <span class="badge bg-{{ $aviso['tono'] }}"><i class="fas fa-{{ $aviso['icono'] }}"></i></span>
                        <span>{{ $aviso['texto'] }}</span>
                    </span>
                    <a href="{{ $aviso['url'] }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                </li>
            @endforeach
        </ul>
    @endif
</div>

{{-- Bloque DINERO DEL MES: no es el acumulado de toda la vida; es el mes que
     corre. Solo quien tiene `dinero.ver` lo ve. --}}
@can('dinero.ver')
    <div class="seccion-titulo">Dinero del mes</div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-kpi etiqueta="Compras" :valor="'$'.number_format($mesCompras['usd'], 2, ',', '.')" :pista="$pistaComprasMes">
                @include('parciales.monto', ['montos' => $mesCompras])
            </x-kpi>
        </div>
        <div class="col-6 col-md-3">
            <x-kpi etiqueta="Gastos operativos" :valor="'$'.number_format($mesGastos['usd'], 2, ',', '.')" :pista="$pistaGastosMes">
                @include('parciales.monto', ['montos' => $mesGastos])
            </x-kpi>
        </div>
        <div class="col-6 col-md-3">
            <x-kpi etiqueta="Ventas" :valor="'$'.number_format($mesVentas['usd'], 2, ',', '.')" :pista="$pistaVentasMes">
                @include('parciales.monto', ['montos' => $mesVentas])
            </x-kpi>
        </div>
        <div class="col-6 col-md-3">
            <x-kpi etiqueta="Balance Neto"
                   :valor="'$'.number_format($mesBalance['usd'], 2, ',', '.')"
                   :color="$mesBalance['usd'] >= 0 ? 'text-success' : 'text-danger'"
                   :pista="$pistaBalanceMes">
                @include('parciales.monto', ['montos' => $mesBalance])
                <div class="small text-muted">Ventas − (compras + gastos)</div>
            </x-kpi>
        </div>
    </div>

    <div class="seccion-titulo">Últimos movimientos</div>
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-app align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Detalle</th>
                        <th class="numero">Monto</th>
                        <th class="numero">En dólares</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movimientos as $mov)
                    <tr>
                        <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($mov['fecha']) }}</td>
                        <td><span class="badge bg-{{ $mov['tono'] }}">{{ $mov['tipo'] }}</span></td>
                        <td>{{ $mov['detalle'] }}</td>
                        <td class="numero text-nowrap">
                            {{ \App\Support\Moneda::simbolo($mov['moneda']) }}
                            {{ number_format($mov['monto'], 2, ',', '.') }}
                        </td>
                        <td class="numero text-nowrap">
                            @include('parciales.monto', ['usd' => $mov['usd'], 'fecha' => $mov['fecha']])
                        </td>
                        <td class="text-end">
                            <a href="{{ $mov['url'] }}" class="btn btn-sm btn-outline-secondary" title="Ver">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty mensaje="Todavía no hay movimientos de dinero." icono="scale-balanced" />
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcan

<div class="seccion-titulo">Producción del mes</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <x-kpi etiqueta="Leche del mes" :valor="number_format($totalLecheMes, 0, ',', '.').' L'" />
    </div>
    <div class="col-6 col-md-4">
        <x-kpi etiqueta="Ganancia de carne (mes)" :valor="number_format($totalCarneMes, 2, ',', '.').' kg'" />
    </div>
    <div class="col-12 col-md-4">
        <div class="card h-100">
            <div class="card-header">Partos próximos (30 días)</div>
            <ul class="list-group list-group-flush">
                @forelse($partosProximos as $p)
                    @php($fpp = \Carbon\Carbon::parse($p->fecha)->addDays(283))
                    <li class="list-group-item d-flex justify-content-between">
                        <strong>{{ $p->animal?->codigo_interno }}</strong>
                        <span>{{ \App\Support\Formato::fechaHumana($fpp) }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted text-center">No hay partos próximos</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

@endsection