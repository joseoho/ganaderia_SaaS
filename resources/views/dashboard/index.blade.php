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

<!-- Tarjetas de resumen -->
<div class="row mb-4">

    <div class="col-md-4">
        <x-kpi etiqueta="Animales" :valor="$totalAnimales" />
    </div>

    {{-- Compras y Gastos van en tarjetas separadas porque son dos cosas
         distintas, y porque el balance resta las dos: sin la de compras, el
         balance no se puede cuadrar mirando la pantalla.

         Todo esto es DINERO: sin el permiso `dinero.ver` no se pinta. Ocultarlo
         no es la seguridad (las rutas responden 403 por su cuenta), es no
         enseñarle al usuario cifras que no le tocan. --}}
    @can('dinero.ver')
        <div class="col-md-4">
            <x-kpi etiqueta="Compras" :valor="'$'.number_format($totalCompras, 2, ',', '.')">
                @include('parciales.monto', ['montos' => $totalesCompras])
            </x-kpi>
        </div>

        <div class="col-md-4">
            <x-kpi etiqueta="Gastos operativos" :valor="'$'.number_format($totalGastos, 2, ',', '.')">
                @include('parciales.monto', ['montos' => $totalesGastos])
            </x-kpi>
        </div>

        <div class="col-md-4">
            <x-kpi etiqueta="Ventas" :valor="'$'.number_format($totalVentas, 2, ',', '.')">
                @include('parciales.monto', ['montos' => $totalesVentas])
            </x-kpi>
        </div>

        <div class="col-md-4">
            <x-kpi etiqueta="Balance Neto"
                   :valor="'$'.number_format($totalVentas - ($totalCompras + $totalGastos), 2, ',', '.')"
                   :color="($totalVentas - ($totalCompras + $totalGastos)) >= 0 ? 'text-success' : 'text-danger'"
                   pista="Ventas − (compras + gastos)">
                @include('parciales.monto', ['montos' => $totalesBalance])
            </x-kpi>
        </div>
    @endcan

    <div class="col-md-4">
        <a href="{{ route('notificaciones.index') }}" class="text-decoration-none text-reset">
            <x-kpi etiqueta="Notificaciones pendientes" :valor="$notificacionesPendientes" pista="Ver avisos" />
        </a>
    </div>

</div>

<!-- Últimas actividades -->
<div class="row">

    {{-- La lista de gastos tambien lleva importes: mismo permiso. --}}
    @can('dinero.ver')
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                Últimos Gastos
            </div>
            <ul class="list-group list-group-flush">
                @forelse($ultimosGastos as $gasto)
                    <li class="list-group-item">
                        {{-- Un gasto tiene CATEGORIA (nomina, mantenimiento); el
                             proveedor es de las compras y en esta tabla no existe:
                             aqui salia un guion vacio en cada fila. --}}
                        <strong>{{ $gasto->categoria }}</strong>
                        @if($gasto->descripcion)
                            — {{ $gasto->descripcion }}
                        @endif
                        <span class="float-end">${{ number_format((float) $gasto->monto, 2) }}</span>
                        <span class="text-muted float-end me-3">{{ \App\Support\Formato::fecha($gasto->fecha) }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted">Sin gastos recientes</li>
                @endforelse
            </ul>
        </div>
    </div>

    @endcan

    @can('dinero.ver')
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                Últimas Ventas
            </div>
            <ul class="list-group list-group-flush">
                @forelse($ultimasVentas as $venta)
                    <li class="list-group-item">
                        <strong>{{ $venta->cliente }}</strong> — 
                        ${{ number_format($venta->monto_total, 2) }}
                        <span class="text-muted float-end">{{ \App\Support\Formato::fecha($venta->fecha) }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted">Sin ventas recientes</li>
                @endforelse
            </ul>
        </div>
    </div>
    @endcan
    <div class="col-md-4">
    <div class="card shadow-sm text-center mb-4">
        <div class="card-header bg-primary text-white">
            Producción de Leche (Mes)
        </div>
        <div class="card-body">
            <h2>{{ $totalLecheMes }} L</h2>
        </div>
    </div>
</div>

    <div class="col-md-4">
        <div class="card shadow-sm text-center mb-4">
            <div class="card-header bg-success text-white">
                Ganancia de Carne (Mes)
            </div>
            <div class="card-body">
                <h2>{{ number_format($totalCarneMes, 2) }} kg</h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-warning text-dark">
            Partos próximos (30 días)
        </div>
        <ul class="list-group list-group-flush">
            @forelse($partosProximos as $p)
                @php
                    $fpp = \Carbon\Carbon::parse($p->fecha)->addDays(283)->format('Y-m-d');
                @endphp
                <li class="list-group-item">
                    <strong>{{ $p->animal?->codigo_interno }}</strong>
                    <span class="float-end">{{ $fpp }}</span>
                </li>
            @empty
                <li class="list-group-item text-center text-muted">
                    No hay partos próximos
                </li>
            @endforelse
        </ul>
    </div>
</div>

</div>

@endsection