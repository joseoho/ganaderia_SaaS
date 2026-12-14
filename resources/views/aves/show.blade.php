@extends('layouts.layout')
@section('title', 'Lote '.$lote->nombre)

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <div>
        <h1 class="page-title h3 mb-0">{{ $lote->nombre }}</h1>
        <p class="text-muted mb-0">
            {{ $lote->galpon?->nombre }} · {{ $tipos[$lote->tipo] ?? $lote->tipo }}
            · entró el {{ \App\Support\Formato::fechaHumana($lote->fecha_entrada) }}
            · {{ number_format($lote->cantidad_inicial, 0, ',', '.') }} aves
            @if(! $lote->estaActivo())
                <span class="badge bg-secondary ms-1">Cerrado {{ \App\Support\Formato::fechaHumana($lote->fecha_salida) }}</span>
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('aves.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        @if($lote->estaActivo())
            <form method="POST" action="{{ route('aves.cerrar', $lote) }}"
                  onsubmit="return confirm('¿Cerrar el lote? Su historial queda guardado.')">
                @csrf
                <button class="btn btn-sm btn-outline-warning">Cerrar lote</button>
            </form>
        @endif
    </div>
</div>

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
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Aves vivas</div>
            <h4 class="mb-0 kpi-valor">{{ number_format($resumen['aves_vivas'], 0, ',', '.') }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Mortalidad</div>
            <h4 class="mb-0 {{ $resumen['mortalidad_pct'] > 5 ? 'text-danger' : '' }}">
                {{ number_format($resumen['mortalidad_pct'], 1, ',', '.') }}%
            </h4>
            <div class="small text-muted">{{ $resumen['mortalidad_total'] }} aves</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">{{ $lote->tipo === 'postura' ? 'Huevos' : 'Días anotados' }}</div>
            <h4 class="mb-0 kpi-valor">
                {{ $lote->tipo === 'postura' ? number_format($resumen['huevos'], 0, ',', '.') : $resumen['dias'] }}
            </h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">{{ $lote->tipo === 'postura' ? 'Postura' : 'Conversión' }}</div>
            <h4 class="mb-0 kpi-valor">
                @if($lote->tipo === 'postura')
                    {{ $resumen['postura_pct'] !== null ? number_format($resumen['postura_pct'], 1, ',', '.').'%' : '—' }}
                @else
                    {{ $resumen['conversion'] !== null ? number_format($resumen['conversion'], 2, ',', '.') : '—' }}
                @endif
            </h4>
            @if($lote->tipo === 'postura' && $resumen['conversion'] !== null)
                <div class="small text-muted">{{ number_format($resumen['conversion'], 2, ',', '.') }} kg/docena</div>
            @endif
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm p-3">
            <h5 class="mb-2">Anotar el parte del día</h5>
            @if($lote->estaActivo())
                <form method="POST" action="{{ route('aves.registrar', $lote) }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Fecha</label>
                            <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                                   value="{{ now()->toDateString() }}" required>
                        </div>
                        @if($lote->tipo === 'postura')
                            <div class="col-6">
                                <label class="form-label small mb-1">Huevos</label>
                                <input type="number" min="0" name="huevos" class="form-control" placeholder="0">
                            </div>
                        @else
                            <div class="col-6">
                                <label class="form-label small mb-1">Peso promedio (kg)</label>
                                <input type="number" step="0.001" min="0" name="peso_promedio" class="form-control" placeholder="0.000">
                            </div>
                        @endif
                        <div class="col-6">
                            <label class="form-label small mb-1">Muertes</label>
                            <input type="number" min="0" name="mortalidad" class="form-control" placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Alimento (kg)</label>
                            <input type="number" step="0.01" min="0" name="alimento_kg" class="form-control" placeholder="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Observaciones</label>
                            <input type="text" name="observaciones" class="form-control" maxlength="255" placeholder="Opcional">
                        </div>
                    </div>
                    <button class="btn btn-success w-100 mt-3">Guardar parte</button>
                    <div class="small text-muted mt-1">Si ya hay un parte de ese día, se corrige.</div>
                </form>
            @else
                <p class="text-muted mb-0">El lote está cerrado: su historial es de solo lectura.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header"><strong>Últimos partes</strong></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th class="text-end">{{ $lote->tipo === 'postura' ? 'Huevos' : 'Peso prom.' }}</th>
                            <th class="text-end">Muertes</th>
                            <th class="text-end">Alimento</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($registros as $registro)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($registro->fecha) }}</td>
                            <td class="text-end">
                                @if($lote->tipo === 'postura')
                                    {{ number_format((int) $registro->huevos, 0, ',', '.') }}
                                @else
                                    {{ $registro->peso_promedio !== null ? number_format((float) $registro->peso_promedio, 3, ',', '.') : '—' }}
                                @endif
                            </td>
                            <td class="text-end">{{ (int) $registro->mortalidad }}</td>
                            <td class="text-end">{{ number_format((float) $registro->alimento_kg, 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Todavía no hay partes anotados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
