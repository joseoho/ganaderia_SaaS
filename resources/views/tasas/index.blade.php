@extends('layouts.layout')
@section('title', 'Tasas de cambio')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Tasas de cambio" />
    <a href="{{ route('configuracion.index') }}" class="btn btn-outline-secondary btn-sm">Configuración</a>
</div>
<p class="text-muted">
    Todo el dinero se guarda además en dólares, que es la moneda base. Cada movimiento usa la tasa de
    <strong>su fecha</strong>: si la tasa sube después, los informes viejos no cambian.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><strong>Tasas cargadas</strong></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 table-app">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Moneda</th>
                            <th class="text-end">1 USD =</th>
                            <th>Fuente</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($tasas as $tasa)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($tasa->fecha) }}</td>
                            <td>{{ $tasa->moneda }}</td>
                            <td class="text-end">{{ number_format((float) $tasa->valor, 2, ',', '.') }}</td>
                            <td class="small">{{ \App\Models\TasaCambio::FUENTES[$tasa->fuente] ?? $tasa->fuente }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('tasas.destroy', $tasa) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay tasas cargadas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm p-3 mb-3">
            <h5 class="mb-3">Cargar tasa</h5>
            <form method="POST" action="{{ route('tasas.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label fw-bold">Moneda</label>
                    <select name="moneda" class="form-select" required>
                        @foreach($monedas as $clave => $etiqueta)
                            <option value="{{ $clave }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ now()->toDateString() }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold">1 USD =</label>
                    <input type="number" step="0.0001" min="0.0001" name="valor" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Fuente</label>
                    <select name="fuente" class="form-select">
                        @foreach($fuentes as $clave => $etiqueta)
                            <option value="{{ $clave }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-success w-100">Guardar tasa</button>
            </form>
        </div>

        <div class="card shadow-sm p-3">
            <h5 class="mb-2">Tasa vigente</h5>
            <div class="d-flex justify-content-between">
                <span>Bolívares</span>
                <strong>{{ $vigentes['VES'] !== null ? 'Bs '.number_format($vigentes['VES'], 2, ',', '.') : 'sin cargar' }}</strong>
            </div>
            <div class="d-flex justify-content-between mt-1">
                <span>Pesos colombianos</span>
                <strong>{{ $vigentes['COP'] !== null ? 'COP$ '.number_format($vigentes['COP'], 2, ',', '.') : 'sin cargar' }}</strong>
            </div>
        </div>
    </div>
</div>

@endsection
