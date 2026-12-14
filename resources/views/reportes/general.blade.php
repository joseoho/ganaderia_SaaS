@extends('layouts.layout')
@section('title', 'Reporte General del Inquilino')

@section('content')
<style>
@media print {

    /* Oculta absolutamente todo */
    body * {
        visibility: hidden !important;
    }

    /* Muestra solo el área del reporte */
    #area-imprimir, #area-imprimir * {
        visibility: visible !important;
    }

    /* Posiciona el reporte al inicio */
    #area-imprimir {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
    }

    /* Página tipo carta */
    @page {
        size: Letter;
        margin: 1.5cm;
    }

    /* Quitar bordes y sombras */
    .card, .table {
        border: none !important;
        box-shadow: none !important;
    }

    /* Ocultar botones, filtros, paginación */
    .btn, button, form, nav, header, footer, .pagination {
        display: none !important;
    }
}
</style>
{{--<div class="card shadow-sm p-4"> --}}
    

 {{-- Rango opcional: sin fechas muestra todo el historial; con fechas, la
     producción (leche y kilos ganados) y los gastos se cortan al rango. --}}
<form method="GET" action="{{ route('reporte.general') }}" class="filtros-barra mb-3 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label" for="g-desde">Desde (opcional)</label>
            <input id="g-desde" type="date" name="desde" class="form-control" value="{{ $desde }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="g-hasta">Hasta (opcional)</label>
            <input id="g-hasta" type="date" name="hasta" class="form-control" value="{{ $hasta }}">
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button class="btn btn-primary">Filtrar</button>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <a href="{{ route('reporte.general') }}" class="btn btn-outline-secondary">Todo el historial</a>
        </div>
    </div>
</form>

 <div id="area-imprimir" class="card shadow-sm p-4">


    <x-page-header titulo="Reporte general" :subtitulo="Auth::user()->inquilino->nombre" />

    <hr>

    <h4>1. Hato (estado actual)</h4>
    <p class="small text-muted">Foto del inventario a hoy; no depende del rango de fechas.</p>
    <ul>
        <li><strong>Total de animales:</strong> {{ $total_animales }}</li>
        <li><strong>Machos:</strong> {{ $machos }}</li>
        <li><strong>Hembras:</strong> {{ $hembras }}</li>
        <li><strong>Madres:</strong> {{ $madres }}</li>
        <li><strong>Padres:</strong> {{ $padres }}</li>
        <li><strong>Mautes:</strong> {{ $mautes }}</li>
    </ul>

    <hr>

    <h4>2. Producción del período</h4>
    <p class="small text-muted">Período: <?php echo e($desde && $hasta ? \App\Support\Formato::fechaHumana($desde).' al '.\App\Support\Formato::fechaHumana($hasta) : 'todo el historial'); ?>.</p>
    <ul>
        <li><strong>Producción total de leche:</strong> {{ $produccion_leche_total }} litros</li>
        <li><strong>Producción total de carne:</strong> {{ number_format($produccion_carne_total, 2, ',', '.') }} kg</li>
    </ul>

    <hr>

    <h4>3. Movimientos Económicos</h4>
    <ul>
        <li><strong>Compras registradas:</strong> {{ $compras }}</li>
        <li><strong>Ventas registradas:</strong> {{ $ventas }}</li>
    </ul>

    <hr>

    <h4>4. Movilizaciones</h4>
    <p>Total de movilizaciones: <strong>{{ $movilizaciones }}</strong></p>

    <hr>

    <h4>5. Reproducción</h4>
    <p>Total de eventos reproductivos: <strong>{{ $reproducciones }}</strong></p>

    <hr>

    <h4>6. Inventario de Insumos</h4>
    <div class="table-responsive">
    <table class="table table-bordered table-app">
        <thead>
            <tr>
                <th>Insumo</th>
                <th>Cantidad</th>
                <th>Unidad</th>
            </tr>
        </thead>
        <tbody>
            @foreach($inventario_insumos as $i)
                <tr>
                    <td>{{ $i->nombre }}</td>
                    <td>{{ $i->cantidad }}</td>
                    <td>{{ $i->unidad }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <hr>

    <h4>7. Animales en Tratamiento (Activos)</h4>
    <ul>
        @forelse($tratamientos_activos as $t)
            <li>
                <strong>{{ $t->animal?->codigo_interno }}</strong> — {{ $t->motivo }}  
                ({{ $t->medicamento }}, desde {{ \App\Support\Formato::fecha($t->fecha) }})
            </li>
        @empty
            <p>No hay tratamientos activos.</p>
        @endforelse
    </ul>

    <hr>

    <h4>8. Histórico de Tratamientos</h4>
    <ul>
        @foreach($tratamientos_historico as $t)
            <li>
                <strong>{{ $t->animal?->codigo_interno }}</strong> — {{ $t->motivo }}  
                ({{ \App\Support\Formato::fecha($t->fecha_inicio) }} a {{ \App\Support\Formato::fecha($t->fecha_fin) ?: 'En curso' }})
            </li>
        @endforeach
    </ul>

    <hr>

    <h4>9. Registro de Vacunas</h4>
    <ul>
        @foreach($vacunas as $v)
            <li>
                <strong>{{ $v->animal?->codigo_interno }}</strong> — {{ $v->nombre }}  
                ({{ \App\Support\Formato::fecha($v->fecha) }})
            </li>
        @endforeach
    </ul>

    <hr>

    <h4>10. Genealogía</h4>
    <ul>
        @foreach($genealogia as $g)
            <li>
                <strong>{{ $g->animal?->codigo_interno }}</strong>  
                Padre: {{ $g->padre ?? 'N/A' }} — Madre: {{ $g->madre ?? 'N/A' }}
            </li>
        @endforeach
    </ul>

    <hr>

    <div class="text-center mt-4">
        <button onclick="window.print()" class="btn btn-primary">Imprimir Reporte</button>
    </div>

</div>

@endsection