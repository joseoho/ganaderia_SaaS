@extends('layouts.layout')
@section('title', 'Tablero de reportes')

@section('content')

<x-page-header titulo="Tablero de reportes"
    subtitulo="Un acceso por cada informe. Los filtros y el rango de fechas se aplican dentro del reporte." />

{{-- ================== Producción ================== --}}
<div class="seccion-titulo">Producción</div>
<div class="row g-3 mb-2">

    <div class="col-12 col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-info p-2"><i class="fas fa-tint"></i></span>
                    <h2 class="page-title h5 mb-0">Reporte de leche del mes</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Producción diaria, controles y arrime del período, con lo pendiente de cobro.
                </p>
                <a href="{{ route('reportes.leche_tanque') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-info p-2"><i class="fas fa-clipboard-check"></i></span>
                    <h2 class="page-title h5 mb-0">Leche por animal</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Litros por vaca y turno en un rango de fechas, con el control de cada animal.
                </p>
                <a href="{{ route('reportes.leche') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success p-2"><i class="fas fa-weight-hanging"></i></span>
                    <h2 class="page-title h5 mb-0">Carne (pesajes)</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Pesajes del período, kilos ganados y ganancia diaria promedio.
                </p>
                <a href="{{ route('reportes.carne') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success p-2"><i class="fas fa-seedling"></i></span>
                    <h2 class="page-title h5 mb-0">Potreros</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Entradas de animales a cada potrero en el rango de fechas.
                </p>
                <a href="{{ route('reportes.potreros') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

</div>

{{-- ================== Dinero ================== --}}
@can('dinero.ver')
    <div class="seccion-titulo">Dinero</div>
    <div class="row g-3 mb-2">

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary p-2"><i class="fas fa-cart-shopping"></i></span>
                        <h2 class="page-title h5 mb-0">Compras</h2>
                    </div>
                    <p class="small text-muted flex-grow-1">
                        Compras a proveedores en el período, con su moneda y el equivalente en dólares.
                    </p>
                    <a href="{{ route('reportes.compras') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                        Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary p-2"><i class="fas fa-cash-register"></i></span>
                        <h2 class="page-title h5 mb-0">Ventas</h2>
                    </div>
                    <p class="small text-muted flex-grow-1">
                        Ventas del período, con su moneda y el equivalente en dólares.
                    </p>
                    <a href="{{ route('reportes.ventas') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                        Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary p-2"><i class="fas fa-wallet"></i></span>
                        <h2 class="page-title h5 mb-0">Gastos</h2>
                    </div>
                    <p class="small text-muted flex-grow-1">
                        Gastos operativos del período por categoría, con su equivalente en dólares.
                    </p>
                    <a href="{{ route('reportes.gastos') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                        Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-warning text-dark p-2"><i class="fas fa-chart-pie"></i></span>
                        <h2 class="page-title h5 mb-0">Análisis financiero</h2>
                    </div>
                    <p class="small text-muted flex-grow-1">
                        Ingresos, egresos y balance del año, y cómo se reparten mes a mes.
                    </p>
                    <a href="{{ route('reportes.financiero') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                        Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>
@endcan

{{-- ================== La finca ================== --}}
<div class="seccion-titulo">La finca</div>
<div class="row g-3">

    <div class="col-12 col-md-6">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-dark p-2"><i class="fas fa-file-lines"></i></span>
                    <h2 class="page-title h5 mb-0">Reporte general</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Inventario del hato, producción del rango, sanidad, potreros y dinero de la finca.
                </p>
                <a href="{{ route('reporte.general') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-dark p-2"><i class="fas fa-cow"></i></span>
                    <h2 class="page-title h5 mb-0">Reporte por animal</h2>
                </div>
                <p class="small text-muted flex-grow-1">
                    Historia de un animal: producción de leche y carne, tratamientos, vacunas y genealogía.
                </p>
                <a href="{{ route('reporte.general.animal.select') }}" class="btn btn-outline-secondary btn-sm align-self-start">
                    Abrir reporte <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

</div>

@endsection
