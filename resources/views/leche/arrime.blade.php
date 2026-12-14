@extends('layouts.layout')
@section('title', 'Arrime de leche')

@section('content')

<x-page-header titulo="Arrime de leche" subtitulo="Lo que sale de la finca hacia la planta o el cliente." />
<p class="text-muted">
    Lo que se entregó a la empresa que compra: litros, precio del litro y si ya pagaron.
    Al marcar una entrega como pagada se registra su venta en el módulo de dinero.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

{{-- Indicadores --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Pendiente de cobro</div>
            <h4 class="mb-1 text-danger">${{ number_format((float) $pendienteTotal, 2, ',', '.') }}</h4>
            @include('parciales.monto', ['montos' => $totalesPendiente])
            <div class="small text-muted">{{ number_format((float) $pendienteLitros, 0, ',', '.') }} L</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Cobrado este mes</div>
            <h4 class="mb-1 text-success">${{ number_format((float) $cobradoMes, 2, ',', '.') }}</h4>
            @include('parciales.monto', ['montos' => $totalesCobrado])
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Litros entregados (mes)</div>
            <h4 class="mb-0 kpi-valor">{{ number_format((float) $litrosMes, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Precio promedio / litro</div>
            <h4 class="mb-0 kpi-valor">{{ $precioPromedio !== null ? '$'.number_format($precioPromedio, 3, ',', '.') : '—' }}</h4>
        </div></div>
    </div>
</div>

{{-- Balance contra el tanque --}}
@if($disponiblesMes > 0)
    <div class="alert alert-light border">
        <strong>Balance del mes:</strong> el tanque dejó
        {{ number_format((float) $disponiblesMes, 0, ',', '.') }} L para vender y se entregaron
        {{ number_format((float) $litrosMes, 0, ',', '.') }} L.
        @php($diferencia = (float) $disponiblesMes - (float) $litrosMes)
        @if(abs($diferencia) < 1)
            Cuadra.
        @elseif($diferencia > 0)
            Faltan {{ number_format($diferencia, 0, ',', '.') }} L por registrar como entrega (o se quedaron en la finca).
        @else
            Se entregaron {{ number_format(abs($diferencia), 0, ',', '.') }} L más de lo que dio el tanque: revisa los litros anotados.
        @endif
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header"><strong>Entregas</strong></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Empresa</th>
                            <th class="text-end">Litros</th>
                            <th class="text-end">$/L</th>
                            <th class="text-end">Monto</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($entregas as $entrega)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($entrega->fecha) }}</td>
                            <td>
                                {{ $entrega->cliente }}
                                @if($entrega->referencia)
                                    <div class="small text-muted">{{ $entrega->referencia }}</div>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format((float) $entrega->litros, 1, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $entrega->precio_litro, 3, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $entrega->monto_total, 2, ',', '.') }}</td>
                            <td>
                                @if($entrega->estaPagada())
                                    <span class="badge bg-success">Pagado</span>
                                    <div class="small text-muted">{{ \App\Support\Formato::fechaHumana($entrega->fecha_pago) }}</div>
                                @else
                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if(! $entrega->estaPagada())
                                    <form method="POST" action="{{ route('leche.arrime.cobrar', $entrega) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="date" name="fecha_pago" class="form-control form-control-sm"
                                               value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}"
                                               style="width:130px" required>
                                        <button class="btn btn-sm btn-outline-success">Cobrado</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('leche.arrime.destroy', $entrega) }}" class="mt-1">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Todavía no hay entregas registradas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm p-3">
            <h5 class="mb-3">Registrar entrega</h5>
            <form method="POST" action="{{ route('leche.arrime.store') }}">
                @csrf

                <div class="mb-2">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha', now()->toDateString()) }}" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Empresa que compra</label>
                    <input type="text" name="cliente" class="form-control" list="empresas" maxlength="120"
                           value="{{ old('cliente') }}" required>
                    <datalist id="empresas">
                        @foreach($clientes as $empresa)
                            <option value="{{ $empresa }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small mb-1">Litros</label>
                        <input type="number" step="0.01" min="0.01" name="litros" class="form-control"
                               value="{{ old('litros') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Precio por litro</label>
                        <input type="number" step="0.0001" min="0" name="precio_litro" class="form-control"
                               value="{{ old('precio_litro') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Moneda</label>
                        <select name="moneda" class="form-select">
                            @foreach($monedas as $clave => $etiqueta)
                                <option value="{{ $clave }}" @if(old('moneda', 'USD') === $clave) selected @endif>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Estado</label>
                        <select name="estado" class="form-select">
                            @foreach($estados as $clave => $etiqueta)
                                <option value="{{ $clave }}" @if(old('estado', 'pendiente') === $clave) selected @endif>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Fecha de pago (si ya pagaron)</label>
                        <input type="date" name="fecha_pago" class="form-control" max="{{ now()->toDateString() }}"
                               value="{{ old('fecha_pago') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Referencia (opcional)</label>
                        <input type="text" name="referencia" class="form-control" maxlength="120" value="{{ old('referencia') }}">
                    </div>
                </div>

                <button class="btn btn-success w-100 mt-3">Guardar entrega</button>
                <div class="small text-muted mt-1">El monto total se calcula: litros × precio.</div>
            </form>
        </div>
    </div>
</div>

@endsection
