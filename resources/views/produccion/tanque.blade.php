@extends('layouts.layout')
@section('title', 'Ordeño del día')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header :titulo="'Ordeño del '.\App\Support\Formato::fechaHumana($fecha)" />
    <div class="d-flex align-items-center gap-1">
        <a href="{{ route('leche.tanque.index', ['fecha' => $fecha->copy()->subDay()->toDateString()]) }}"
           class="btn btn-sm btn-outline-secondary" title="Día anterior">←</a>

        <form method="GET" action="{{ route('leche.tanque.index') }}" class="d-flex gap-2">
            <input type="date" name="fecha" class="form-control form-control-sm"
                   value="{{ $fecha->toDateString() }}" max="{{ now()->toDateString() }}"
                   onchange="this.form.submit()">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Ver día</button>
        </form>

        @if(! $esHoy)
            <a href="{{ route('leche.tanque.index', ['fecha' => $fecha->copy()->addDay()->toDateString()]) }}"
               class="btn btn-sm btn-outline-secondary" title="Día siguiente">→</a>
            <a href="{{ route('leche.tanque.index') }}" class="btn btn-sm btn-outline-primary">Hoy</a>
        @endif
    </div>
</div>
<p class="text-muted">
    Se anota lo que dio el tanque en cada turno: litros y vacas ordeñadas. El detalle por vaca es el
    control lechero y se hace 2–4 veces al mes, no todos los días.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

{{-- Indicadores del mes --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros del mes</div>
            <h4 class="mb-0">{{ number_format($litrosMes, 0, ',', '.') }} L</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros por vaca (mes)</div>
            <h4 class="mb-0">{{ $litrosPorVacaMes !== null ? number_format($litrosPorVacaMes, 2, ',', '.') : '—' }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Turnos anotados {{ $esHoy ? "hoy" : "ese día" }}</div>
            <h4 class="mb-0">{{ $delDia->count() }} / 2</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm text-center h-100"><div class="card-body">
            <div class="text-muted small">Litros {{ $esHoy ? "de hoy" : "del día" }}</div>
            <h4 class="mb-0">{{ number_format((float) $delDia->sum('litros'), 0, ',', '.') }} L</h4>
        </div></div>
    </div>
</div>

@if($delDia->isEmpty())
    <div class="alert alert-warning">
        No hay ordeños anotados el {{ \App\Support\Formato::fechaHumana($fecha) }}.
        @if($esHoy) Anota el turno de la mañana o de la tarde aquí abajo. @endif
    </div>
@endif
{{-- Los dos turnos del día --}}
<div class="row g-3 mb-4">
    @foreach(['manana', 'tarde'] as $turno)
        @php($registro = $delDia->get($turno))
        <div class="col-md-6">
            <div class="card shadow-sm h-100 {{ $registro ? 'border-success' : '' }}">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ \App\Models\ProduccionTanque::TURNOS[$turno] }}</strong>
                    @if($registro)
                        <span class="badge bg-success">Anotado</span>
                    @else
                        <span class="badge bg-secondary">Falta</span>
                    @endif
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('leche.tanque.store') }}">
                        @csrf
                        <input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}">
                        <input type="hidden" name="turno" value="{{ $turno }}">

                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small mb-1">Litros del tanque</label>
                                <input type="number" step="0.01" min="0" name="litros" class="form-control"
                                       value="{{ $registro?->litros }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Vacas ordeñadas</label>
                                <input type="number" min="0" name="vacas_ordenadas" class="form-control"
                                       value="{{ $registro?->vacas_ordenadas }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Para terneros / queso</label>
                                <input type="number" step="0.01" min="0" name="litros_autoconsumo" class="form-control"
                                       value="{{ $registro?->litros_autoconsumo ?? 0 }}">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <button class="btn btn-success w-100">{{ $registro ? 'Corregir' : 'Guardar' }}</button>
                            </div>
                        </div>

                        @if($registro)
                            <div class="mt-2 small text-muted">
                                {{ $registro->litrosPorVaca() !== null
                                    ? number_format($registro->litrosPorVaca(), 2, ',', '.').' L por vaca'
                                    : 'Sin dato de vacas' }}
                                · quedan {{ number_format($registro->litrosDisponibles(), 1, ',', '.') }} L para vender
                            </div>
                        @endif
                    </form>

                    @if($registro)
                        <form method="POST" action="{{ route('leche.tanque.destroy', $registro) }}" class="mt-1">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link btn-sm text-danger p-0">Eliminar registro</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Un solo ordeño al día --}}
<details class="mb-4">
    <summary class="text-muted">Se ordeña una sola vez al día (registrar turno único)</summary>
    <div class="card shadow-sm mt-2">
        <div class="card-body">
            <form method="POST" action="{{ route('leche.tanque.store') }}" class="row g-2 align-items-end">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}">
                <input type="hidden" name="turno" value="unico">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Litros</label>
                    <input type="number" step="0.01" min="0" name="litros" class="form-control" required
                           value="{{ $delDia->get('unico')?->litros }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Vacas ordeñadas</label>
                    <input type="number" min="0" name="vacas_ordenadas" class="form-control"
                           value="{{ $delDia->get('unico')?->vacas_ordenadas }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Autoconsumo</label>
                    <input type="number" step="0.01" min="0" name="litros_autoconsumo" class="form-control"
                           value="{{ $delDia->get('unico')?->litros_autoconsumo ?? 0 }}">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-success w-100">Guardar turno único</button>
                </div>
            </form>
        </div>
    </div>
</details>

{{-- Últimos 30 días --}}
<div class="card shadow-sm">
    <div class="card-header"><strong>Últimos 30 días</strong></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Turno</th>
                    <th class="text-end">Litros</th>
                    <th class="text-end">Vacas</th>
                    <th class="text-end">L/vaca</th>
                    <th class="text-end">Para vender</th>
                </tr>
            </thead>
            <tbody>
            @forelse($ultimos as $registro)
                <tr>
                    <td>{{ \App\Support\Formato::fechaHumana($registro->fecha) }}</td>
                    <td>{{ $registro->etiquetaTurno() }}</td>
                    <td class="text-end">{{ number_format((float) $registro->litros, 1, ',', '.') }}</td>
                    <td class="text-end">{{ $registro->vacas_ordenadas ?? '—' }}</td>
                    <td class="text-end">{{ $registro->litrosPorVaca() !== null ? number_format($registro->litrosPorVaca(), 2, ',', '.') : '—' }}</td>
                    <td class="text-end">{{ number_format($registro->litrosDisponibles(), 1, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">Todavía no hay ordeños anotados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
