@extends('layouts.layout')
@section('title', 'Partos y destete')

@section('content')

<h2 class="mb-1">Partos y destete</h2>
<p class="text-muted">
    Cada parto con su cría, sexo y peso al nacer. Si escribes el código de la cría, el becerro queda
    como animal del hato desde el primer día. El destete se registra aparte, con su fecha y peso.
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
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Madre</th>
                            <th>Cría</th>
                            <th>Peso nacer</th>
                            <th>Destete</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($partos as $parto)
                        <tr>
                            <td>{{ \App\Support\Formato::fechaHumana($parto->fecha) }}</td>
                            <td>{{ $parto->animal?->codigo_interno }}</td>
                            <td>
                                {{ $parto->cria_codigo ?: '—' }}
                                @if($parto->cria_sexo)
                                    <span class="badge bg-light text-dark">{{ $parto->cria_sexo === 'M' ? 'Macho' : 'Hembra' }}</span>
                                @endif
                            </td>
                            <td>{{ $parto->peso_nacimiento ? $parto->peso_nacimiento.' kg' : '—' }}</td>
                            <td>
                                @if($parto->estaDestetado())
                                    {{ \App\Support\Formato::fechaHumana($parto->fecha_destete) }}
                                    @if($parto->peso_destete)<span class="text-muted small">({{ $parto->peso_destete }} kg)</span>@endif
                                @else
                                    <form method="POST" action="{{ route('partos.destetar', $parto) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="date" name="fecha_destete" class="form-control form-control-sm"
                                               max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                                        <input type="number" step="0.01" min="1" name="peso_destete"
                                               class="form-control form-control-sm" placeholder="kg" style="width:80px">
                                        <button class="btn btn-sm btn-outline-primary">Destetar</button>
                                    </form>
                                @endif
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('partos.destroy', $parto) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay partos registrados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm p-3">
            <h5 class="mb-3">Registrar parto</h5>
            <form method="POST" action="{{ route('partos.store') }}">
                @csrf

                <div class="mb-2">
                    <label class="form-label fw-bold">Madre</label>
                    <select name="animal_id" class="form-select" required>
                        <option value="">Seleccione…</option>
                        @foreach($animales as $animal)
                            <option value="{{ $animal->id }}" @if((string) old('animal_id') === (string) $animal->id) selected @endif>
                                {{ $animal->codigo_interno }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Fecha del parto</label>
                    <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha', now()->toDateString()) }}" required>
                </div>

                <div class="mb-2">
                    <label class="form-label">Código de la cría (opcional)</label>
                    <input type="text" name="cria_codigo" class="form-control" maxlength="100" value="{{ old('cria_codigo') }}">
                    <small class="text-muted">Si lo escribes, el becerro se crea como animal del hato.</small>
                </div>

                <div class="mb-2">
                    <label class="form-label">Sexo de la cría</label>
                    <select name="cria_sexo" class="form-select">
                        <option value="H" @if(old('cria_sexo') === 'H') selected @endif>Hembra</option>
                        <option value="M" @if(old('cria_sexo') === 'M') selected @endif>Macho</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Peso al nacer (kg)</label>
                    <input type="number" step="0.01" min="1" name="peso_nacimiento" class="form-control"
                           value="{{ old('peso_nacimiento') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Observaciones</label>
                    <textarea name="observaciones" class="form-control" rows="2" maxlength="500">{{ old('observaciones') }}</textarea>
                </div>

                <button class="btn btn-success w-100">Guardar parto</button>
            </form>
        </div>
    </div>
</div>

@endsection
