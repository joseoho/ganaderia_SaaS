@extends('layouts.layout')
@section('title', 'Reporte de gastos')

@section('content')

<style>
@media print {
    body * { visibility: hidden !important; }
    #area-imprimir, #area-imprimir * { visibility: visible !important; }
    #area-imprimir { position: absolute; left: 0; top: 0; width: 100%; }
    @page { size: Letter; margin: 1cm; }
    .btn, nav, header, footer, form { display: none !important; }
}
</style>

<div class="no-print mb-3">
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="fas fa-print me-1"></i> Imprimir
    </button>
    <a href="{{ route('reportes.gastos') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Cambiar rango
    </a>
</div>

<div id="area-imprimir">
    <x-page-header titulo="Reporte de gastos"
        :subtitulo="\App\Support\Formato::fechaHumana($desde).' al '.\App\Support\Formato::fechaHumana($hasta)" />

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4">
            <x-kpi etiqueta="Gastos registrados" :valor="$totalGastos" />
        </div>
        <div class="col-6 col-md-4">
            <x-kpi etiqueta="Monto total" :valor="'$'.number_format((float) $montoTotal, 2, ',', '.')">
                @include('parciales.monto', ['montos' => $totalesMonto])
            </x-kpi>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-app align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th class="numero">Monto</th>
                        <th class="numero">En dólares</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($gastos as $gasto)
                    <tr>
                        <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($gasto->fecha) }}</td>
                        <td><span class="badge bg-light text-dark">{{ $gasto->categoria }}</span></td>
                        <td>{{ $gasto->descripcion ?: '—' }}</td>
                        <td class="numero text-nowrap">
                            {{ \App\Support\Moneda::simbolo($gasto->moneda ?? 'USD') }}
                            {{ number_format((float) $gasto->monto, 2, ',', '.') }} {{ $gasto->moneda }}
                        </td>
                        <td class="numero text-nowrap">
                            @include('parciales.monto', ['usd' => (float) ($gasto->monto_usd ?? $gasto->monto), 'fecha' => $gasto->fecha])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty mensaje="No hay gastos registrados en ese rango de fechas." icono="wallet" />
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
