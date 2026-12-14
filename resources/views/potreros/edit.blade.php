@extends('layouts.layout')

@section('content')

<div class="container">

    <x-page-header titulo="Editar Potrero" />

    <div class="card shadow-sm p-4">

        <form action="{{ route('potreros.update', $potrero->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Nombre del potrero</label>
                <input type="text" name="nombre" class="form-control" value="{{ $potrero->nombre }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Tamaño (hectáreas)</label>
                <input type="number" step="0.01" name="tamano" class="form-control" value="{{ $potrero->tamano }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Tipo de pasto</label>
                <input type="text" name="tipo_pasto" class="form-control" value="{{ $potrero->tipo_pasto }}">
            </div>

             <div class="mb-3">
                <label class="form-label">Tipo</label>
                <select name="estado" class="form-select" required>
                    @php
                        // Se conserva el valor guardado aunque no este en la lista: si no,
                        // el navegador enviaria la primera opcion y el estado cambiaria solo.
                        $estados = ['descanso' => 'Descanso', 'ocupado' => 'Ocupado', 'recuperacion' => 'Recuperación'];
                        $estadoActual = old('estado', $potrero->estado);
                        if ($estadoActual && ! array_key_exists($estadoActual, $estados)) {
                            $estados[$estadoActual] = $estadoActual;
                        }
                    @endphp
                    @foreach ($estados as $valor => $texto)
                        <option value="{{ $valor }}" {{ $estadoActual == $valor ? 'selected' : '' }}>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-primary">Actualizar</button>
            <a href="{{ route('potreros.index') }}" class="btn btn-secondary">Cancelar</a>

        </form>

    </div>

</div>

@endsection