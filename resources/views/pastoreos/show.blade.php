@extends('layouts.layout')
@section('title', 'Negocio de pastoreo · '.$pastoreo->tercero)

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <div>
        <h1 class="page-title h3 mb-0">Negocio con {{ $pastoreo->tercero }}</h1>
        <p class="text-muted mb-0">
            Entregado el {{ \App\Support\Formato::fechaHumana($pastoreo->fecha_inicio) }}
            · {{ \App\Models\Pastoreo::MODALIDADES[$pastoreo->modalidad] ?? $pastoreo->modalidad }}
            @if($pastoreo->estaAbierto())
                <span class="badge bg-primary ms-1">Abierto</span>
            @else
                <span class="badge bg-secondary ms-1">Cerrado el {{ \App\Support\Formato::fechaHumana($pastoreo->fecha_cierre) }}</span>
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pastoreos.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        @if($pastoreo->estaAbierto())
            <form method="POST" action="{{ route('pastoreos.destroy', $pastoreo) }}"
                  onsubmit="return confirm('¿Eliminar el negocio? Los animales quedarán activos.')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Eliminar negocio</button>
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

{{-- Liquidación --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Kilos de entrega</div>
            <h4 class="mb-0 kpi-valor">{{ number_format($liquidacion['kilos_iniciales'], 1, ',', '.') }} kg</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Kilos de salida</div>
            <h4 class="mb-0 kpi-valor">{{ number_format($liquidacion['kilos_finales'], 1, ',', '.') }} kg</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Kilos ganados</div>
            <h4 class="mb-0 {{ $liquidacion['kilos_ganados'] < 0 ? 'text-danger' : 'text-success' }}">
                {{ number_format($liquidacion['kilos_ganados'], 1, ',', '.') }} kg
            </h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kpi-card shadow-sm text-center h-100"><div class="card-body">
            <div class="kpi-etiqueta">Animales sin salida</div>
            <h4 class="mb-0 kpi-valor">{{ $liquidacion['animales_sin_salida'] }}</h4>
        </div></div>
    </div>
</div>

@can('dinero.ver')
    <div class="card shadow-sm mb-3">
        <div class="card-header"><strong>Reparto</strong></div>
        <div class="card-body">
            @if($liquidacion['ganancia_valorizada'] === null)
                <p class="text-muted mb-0">
                    Todavía no hay precio de cierre: al cerrar el negocio se valoriza la ganancia y se calcula el reparto.
                    @if($liquidacion['valor_inicial'] > 0)
                        Valor de entrega de los animales: ${{ number_format($liquidacion['valor_inicial'], 2, ',', '.') }}.
                    @endif
                </p>
            @else
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="kpi-etiqueta">Precio por kilo</div>
                        <h5>${{ number_format((float) $liquidacion['precio_kilo'], 2, ',', '.') }}</h5>
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-etiqueta">Ganancia valorizada</div>
                        <h5>${{ number_format((float) $liquidacion['ganancia_valorizada'], 2, ',', '.') }}</h5>
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-etiqueta">Para el dueño</div>
                        <h5 class="text-success mb-1">${{ number_format((float) $liquidacion['parte_dueno'], 2, ',', '.') }}</h5>
                            @include('parciales.monto', ['montos' => $totalesDueno])
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-etiqueta">Para el cuidador</div>
                        <h5 class="mb-1">${{ number_format((float) $liquidacion['parte_tercero'], 2, ',', '.') }}</h5>
                            @include('parciales.monto', ['montos' => $totalesTercero])
                    </div>
                </div>
                <p class="small text-muted mb-0 mt-2">
                    La liquidación es sobre la ganancia: el dueño conserva el animal (o su valor de entrega).
                </p>
            @endif
        </div>
    </div>
@endcan

{{-- Animales --}}
<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between">
        <strong>Animales del negocio</strong>
        <span class="text-muted small">{{ $animales->count() }} animal(es)</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Animal</th>
                    <th class="text-end">Entrega (kg)</th>
                    <th class="text-end">Salida (kg)</th>
                    <th class="text-end">Ganados</th>
                    <th>Resultado</th>
                    <th class="text-end">Registrar salida</th>
                </tr>
            </thead>
            <tbody>
            @forelse($animales as $fila)
                <tr>
                    <td>{{ $fila->animal?->codigo_interno ?? '—' }}</td>
                    <td class="text-end">{{ number_format((float) $fila->peso_inicial, 1, ',', '.') }}</td>
                    <td class="text-end">{{ $fila->peso_final !== null ? number_format((float) $fila->peso_final, 1, ',', '.') : '—' }}</td>
                    <td class="text-end">
                        @if($fila->kilosGanados() === null)
                            <span class="text-muted">—</span>
                        @else
                            <strong class="{{ $fila->kilosGanados() < 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($fila->kilosGanados(), 1, ',', '.') }}
                            </strong>
                        @endif
                    </td>
                    <td class="small">
                        @if($fila->resultado)
                            {{ \App\Models\PastoreoAnimal::RESULTADOS[$fila->resultado] ?? $fila->resultado }}
                            <div class="text-muted">{{ \App\Support\Formato::fechaHumana($fila->fecha_salida) }}</div>
                        @else
                            <span class="text-muted">En pastoreo</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($fila->tieneSalida())
                            <span class="text-muted small">Registrada</span>
                        @else
                            <form method="POST" action="{{ route('pastoreos.salida', $fila) }}" class="d-flex gap-1 justify-content-end">
                                @csrf
                                <input type="number" step="0.01" min="1" name="peso_final" class="form-control form-control-sm"
                                       style="width:90px" placeholder="kg" required>
                                <input type="date" name="fecha_salida" class="form-control form-control-sm"
                                       style="width:130px" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                <select name="resultado" class="form-select form-select-sm" style="width:120px">
                                    @foreach($resultados as $valor => $etiqueta)
                                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Guardar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">Sin animales en este negocio.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($pastoreo->estaAbierto())
    <div class="row g-3">
        {{-- Cerrar negocio --}}
        <div class="col-lg-5">
            <div class="card shadow-sm p-3">
                <h5 class="mb-2">Cerrar el negocio</h5>
                <p class="text-muted small">
                    Al cerrar se valoriza la ganancia con el precio de venta del kilo y se reparte.
                    Los animales sin salida registrada no cuentan.
                </p>
                <form method="POST" action="{{ route('pastoreos.cerrar', $pastoreo) }}" class="row g-2">
                    @csrf
                    <div class="col-6">
                        <label class="form-label small mb-1">Precio por kilo al cerrar</label>
                        <input type="number" step="0.0001" min="0.0001" name="precio_kilo_cierre" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1">Fecha de cierre</label>
                        <input type="date" name="fecha_cierre" class="form-control" max="{{ now()->toDateString() }}"
                               value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-success w-100">Cerrar y calcular reparto</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Agregar animales --}}
        <div class="col-lg-7">
            <div class="card shadow-sm p-3">
                <h5 class="mb-2">Agregar animales</h5>
                @if($disponibles->isEmpty())
                    <p class="text-muted mb-0">No hay animales disponibles.</p>
                @else
                    <form method="POST" action="{{ route('pastoreos.agregar', $pastoreo) }}">
                        @csrf
                        <div class="table-responsive" style="max-height:260px; overflow:auto">
                            <table class="table table-sm align-middle mb-2">
                                <tbody>
                                @foreach($disponibles as $animal)
                                    <tr>
                                        <td>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="elegidos[]"
                                                       value="{{ $animal->id }}" id="ag-{{ $animal->id }}">
                                                <label class="form-check-label" for="ag-{{ $animal->id }}">
                                                    {{ $animal->codigo_interno }}
                                                </label>
                                            </div>
                                        </td>
                                        <td style="width:110px">
                                            <input type="number" step="0.01" min="1" name="pesos[{{ $animal->id }}]"
                                                   class="form-control form-control-sm" placeholder="kg">
                                        </td>
                                        <td style="width:110px">
                                            <input type="number" step="0.01" min="0" name="valores[{{ $animal->id }}]"
                                                   class="form-control form-control-sm" placeholder="$">
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button class="btn btn-sm btn-primary">Agregar al negocio</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="alert alert-secondary">
        Este negocio está cerrado. La liquidación de arriba es la definitiva.
    </div>
@endif

@endsection
