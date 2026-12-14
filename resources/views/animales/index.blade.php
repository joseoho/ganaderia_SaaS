@extends('layouts.layout')
@section('title', 'Animales')

@section('content')

<x-page-header titulo="Animales" subtitulo="El hato de la finca, con su lote, categoría y peso actual.">
    <a href="{{ route('exportar', ['tipo' => 'animales']) }}" class="btn btn-outline-success">
        <i class="fas fa-file-excel me-1"></i> Excel
    </a>
    <a href="{{ route('animales.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Registrar animal
    </a>
</x-page-header>

<form method="GET" action="{{ route('animales.index') }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label class="form-label" for="f-search">Buscar</label>
            <input id="f-search" type="text" name="search" class="form-control"
                   placeholder="Código o raza" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="f-especie">Especie</label>
            <select id="f-especie" name="especie" class="form-select">
                <option value="">Todas</option>
                @foreach($especies as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('especie') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="f-lote">Lote</label>
            <select id="f-lote" name="lote" class="form-select">
                <option value="">Todos</option>
                @foreach($lotes as $lote)
                    <option value="{{ $lote->id }}" @if((string) request('lote') === (string) $lote->id) selected @endif>{{ $lote->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="f-sexo">Sexo</label>
            <select id="f-sexo" name="sexo" class="form-select">
                <option value="">Ambos</option>
                <option value="H" @if(request('sexo') === 'H') selected @endif>Hembra</option>
                <option value="M" @if(request('sexo') === 'M') selected @endif>Macho</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="f-estado">Estado</label>
            <select id="f-estado" name="estado" class="form-select">
                <option value="">Todos</option>
                @foreach($estados as $valor => $etiqueta)
                    <option value="{{ $valor }}" @if(request('estado') === $valor) selected @endif>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-1 d-grid">
            <button class="btn btn-primary">Filtrar</button>
        </div>
    </div>

    <div class="row g-2 align-items-end mt-1">
        <div class="col-6 col-md-3">
            <label class="form-label" for="f-desde">Nacidos desde</label>
            <input id="f-desde" type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="f-hasta">Nacidos hasta</label>
            <input id="f-hasta" type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
        </div>
        <div class="col-12 col-md-2">
            <a href="{{ route('animales.index') }}" class="btn btn-outline-secondary w-100">
                <i class="fas fa-eraser me-1"></i> Limpiar
            </a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-app align-middle mb-0">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Categoría</th>
                    <th>Raza</th>
                    <th>Sexo</th>
                    <th>Nacimiento</th>
                    <th>Lote</th>
                    <th class="numero">Peso actual</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($animales as $animal)
                <tr>
                    <td class="fw-semibold">{{ $animal->codigo_interno }}</td>
                    <td>
                        {{ \App\Support\CatalogoAnimal::CATEGORIAS[$animal->categoria] ?? $animal->categoria }}
                        <div class="small text-muted">{{ \App\Support\CatalogoAnimal::ESPECIES[$animal->especie] ?? $animal->especie }}</div>
                    </td>
                    <td>{{ $animal->raza }}</td>
                    <td>{{ $animal->sexo === 'H' ? 'Hembra' : 'Macho' }}</td>
                    <td class="text-nowrap">{{ \App\Support\Formato::fechaHumana($animal->fecha_nacimiento) }}</td>
                    <td class="small">{{ $animal->lote?->nombre ?? '—' }}</td>
                    <td class="numero text-nowrap">
                        @php($peso = $animal->ultimoPeso())
                        @if($peso !== null)
                            {{ number_format($peso, 2, ',', '.') }} kg
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td><x-badge-estado :estado="$animal->estado" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('animales.show', $animal->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver ficha">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('animales.edit', $animal->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="{{ route('animal.qr.show', $animal->id) }}" target="_blank" rel="noopener"
                           class="btn btn-sm btn-outline-secondary" title="Ver QR">
                            <i class="fas fa-qrcode"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">
                        <x-empty mensaje="No hay animales con esos filtros. Usa el boton Registrar animal para crear el primero." icono="cow" />
                    </td>
                </tr>
            @endforelse
        </table>
    </div>
</div>

<div class="mt-3">{{ $animales->links() }}</div>

@endsection
