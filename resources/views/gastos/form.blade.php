@extends('layouts.layout')
@section('title', $gasto->exists ? 'Editar gasto' : 'Registrar gasto')

@section('content')

<x-page-header
    :titulo="$gasto->exists ? 'Editar gasto' : 'Registrar gasto'"
    subtitulo="El costo de operar la finca: nómina, servicios, mantenimiento, combustible." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $gasto->exists ? route('gastos.update', $gasto->id) : route('gastos.store') }}">
            @csrf
            @if($gasto->exists)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="fecha" class="form-label">Fecha <span class="obligatorio">*</span></label>
                    <input type="date" name="fecha" id="fecha" required
                           class="form-control @error('fecha') is-invalid @enderror"
                           max="{{ now()->toDateString() }}"
                           value="{{ old('fecha', \App\Support\Formato::fecha($gasto->fecha ?? null) ?: now()->toDateString()) }}">
                    @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label for="categoria" class="form-label">Categoría <span class="obligatorio">*</span></label>
                    <select name="categoria" id="categoria" required
                            class="form-select @error('categoria') is-invalid @enderror">
                        @php
                            $categoriaActual = (string) old('categoria', $gasto->categoria ?? '');
                            $categorias = [
                                'Nomina' => 'Nómina (pago de personal)',
                                'Servicios' => 'Servicios (luz, agua, internet)',
                                'Mantenimiento' => 'Mantenimiento de cercas y maquinaria',
                                'Combustible' => 'Combustible y transporte',
                                'Alimentacion' => 'Alimentación extra',
                                'Insumos' => 'Insumos de limpieza y finca',
                                'Otros' => 'Otros',
                            ];
                            // Si el gasto viejo tiene una categoria que no esta en la lista,
                            // se muestra igual para no perderla al guardar.
                            $conocida = false;
                            foreach (array_keys($categorias) as $clave) {
                                if (strcasecmp($clave, $categoriaActual) === 0) { $conocida = true; break; }
                            }
                            if ($categoriaActual !== '' && ! $conocida) {
                                $categorias = [$categoriaActual => $categoriaActual] + $categorias;
                            }
                        @endphp
                        <option value="">Seleccione…</option>
                        @foreach($categorias as $valor => $etiqueta)
                            <option value="{{ $valor }}" @if(strcasecmp($valor, $categoriaActual) === 0) selected @endif>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label for="monto" class="form-label">Monto <span class="obligatorio">*</span></label>
                    <input type="number" step="0.01" min="0" name="monto" id="monto" required
                           class="form-control @error('monto') is-invalid @enderror"
                           value="{{ old('monto', $gasto->monto ?? '') }}">
                    @error('monto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @include('parciales.moneda', ['moneda' => $gasto->moneda ?? 'USD'])

                <div class="col-12">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea name="descripcion" id="descripcion" rows="2" maxlength="255"
                              class="form-control">{{ old('descripcion', $gasto->descripcion ?? '') }}</textarea>
                </div>
            </div>

            @include('parciales.form-acciones', [
                'cancelar' => route('gastos.index'),
                'textoBoton' => $gasto->exists ? 'Actualizar gasto' : 'Guardar gasto',
            ])
        </form>
    </div>
</div>

@endsection
