@extends('layouts.layout')
@section('title', 'Ingresos y egresos')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Ingresos y egresos" />
    <a href="{{ route('tasas.index') }}" class="btn btn-outline-secondary btn-sm">Tasas de cambio</a>
</div>
<p class="text-muted">
    El libro único de la finca. Compras, ventas, gastos y arrime llegan aquí solos; lo que no pasa por
    esas pantallas se carga a mano. Los totales están en dólares.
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

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Ingresos</div>
            <h4 class="mb-1 text-success">${{ number_format($ingresos, 2, ',', '.') }}</h4>
                @include('parciales.monto', ['montos' => $totalesIngresos])
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Egresos</div>
            <h4 class="mb-1 text-danger">${{ number_format($egresos, 2, ',', '.') }}</h4>
                @include('parciales.monto', ['montos' => $totalesEgresos])
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Neto</div>
            <h4 class="mb-1 {{ $neto < 0 ? 'text-danger' : 'text-success' }}">${{ number_format($neto, 2, ',', '.') }}</h4>
                @include('parciales.monto', ['montos' => $totalesNeto])
        </div></div>
    </div>
</div>

{{-- Filtros --}}
<form method="GET" action="{{ route('movimientos.index') }}" class="card shadow-sm p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Tipo</label>
            <select name="tipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($tipos as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('tipo') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Origen</label>
            <select name="origen" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($origenes as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('origen') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="{{ request('desde') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="{{ request('hasta') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Buscar</label>
            <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}"
                   placeholder="proveedor, cliente, texto">
        </div>
        <div class="col-6 col-md-2 d-grid">
            <button class="btn btn-sm btn-primary">Filtrar</button>
        </div>
    </div>
</form>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><strong>Movimientos</strong></div>
            <div class="table-responsive">
                
<div class="d-flex justify-content-end mb-2">
    <a href="{{ route('exportar', ['tipo' => 'movimientos']) }}" class="btn btn-sm btn-outline-success">
        <i class="fas fa-file-excel"></i> Descargar Excel
    </a>
</div>

<table class="table align-middle mb-0 table-app">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Categoría</th>
                            <th>Contraparte</th>
                            <th class="text-end">Monto</th>
                            <th class="text-end">USD</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($movimientos as $mov)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($mov->fecha) }}</td>
                            <td>
                                @if($mov->esIngreso())
                                    <span class="badge bg-success">Ingreso</span>
                                @else
                                    <span class="badge bg-danger">Egreso</span>
                                @endif
                            </td>
                            <td class="small">
                                {{ $mov->categoria }}
                                <div class="text-muted">{{ \App\Models\Movimiento::ORIGENES[$mov->origen] ?? $mov->origen }}</div>
                            </td>
                            <td class="small">
                                {{ $mov->contraparte ?: '—' }}
                                @if($mov->descripcion)
                                    <div class="text-muted">{{ \Illuminate\Support\Str::limit($mov->descripcion, 40) }}</div>
                                @endif
                            </td>
                            <td class="text-end">{{ \App\Support\Moneda::simbolo($mov->moneda) }} {{ number_format((float) $mov->monto, 2, ',', '.') }}</td>
                            <td class="text-end">
                                {{ $mov->monto_usd !== null ? '$'.number_format((float) $mov->monto_usd, 2, ',', '.') : 'sin tasa' }}
                            </td>
                            <td class="text-end">
                                @if($mov->esManual())
                                    <form method="POST" action="{{ route('movimientos.destroy', $mov) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay movimientos con esos filtros.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $movimientos->links() }}</div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm p-3">
            <h5 class="mb-3">Cargar movimiento a mano</h5>
            <form method="POST" action="{{ route('movimientos.store') }}">
                @csrf

                <div class="mb-2">
                    <label class="form-label fw-bold">Tipo</label>
                    <select name="tipo" class="form-select">
                        @foreach($tipos as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small mb-1">Categoría</label>
                        <input type="text" name="categoria" class="form-control" maxlength="60" required
                               placeholder="Nómina, servicios…">
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Fecha</label>
                        <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                               value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Contraparte</label>
                        <input type="text" name="contraparte" class="form-control" maxlength="120" placeholder="Opcional">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Descripción</label>
                        <input type="text" name="descripcion" class="form-control" maxlength="255" placeholder="Opcional">
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Moneda</label>
                        <select name="moneda" class="form-select">
                            @foreach($monedas as $clave => $etiqueta)
                                <option value="{{ $clave }}">{{ $clave }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Monto</label>
                        <input type="number" step="0.01" min="0.01" name="monto" class="form-control" required>
                    </div>
                </div>

                <button class="btn btn-success w-100 mt-3">Guardar movimiento</button>
                <div class="small text-muted mt-1">Se valoriza en USD con la tasa de la fecha.</div>
            </form>
        </div>
    </div>
</div>

@endsection
