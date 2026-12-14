@extends('layouts.layout')
@section('title', 'Insumo · '.$inventario->nombre)

@section('content')

<x-page-header titulo="Detalle del insumo" :subtitulo="$inventario->nombre">
    <a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <a href="{{ route('inventario.edit', $inventario) }}" class="btn btn-outline-secondary">
        <i class="fas fa-pen me-1"></i> Editar
    </a>
</x-page-header>

<div class="card" style="max-width: 42rem">
    <div class="card-body">
        @if($inventario->estaBajo())
            <div class="alert alert-danger">Stock bajo: quedan {{ $inventario->cantidad }} {{ $inventario->unidad }} y el mínimo es {{ $inventario->minimo }}.</div>
        @endif

        <dl class="row mb-0">
            <dt class="col-sm-4">Categoría</dt>
            <dd class="col-sm-8">{{ ucfirst($inventario->categoria ?? '—') }}</dd>

            <dt class="col-sm-4">Cantidad</dt>
            <dd class="col-sm-8">{{ $inventario->cantidad }} {{ $inventario->unidad }}</dd>

            <dt class="col-sm-4">Mínimo</dt>
            <dd class="col-sm-8">{{ $inventario->minimo ?? '—' }}</dd>

            <dt class="col-sm-4">Ubicación</dt>
            <dd class="col-sm-8">{{ $inventario->ubicacion ?: '—' }}</dd>

            <dt class="col-sm-4">Fecha de ingreso</dt>
            <dd class="col-sm-8">{{ $inventario->fecha_ingreso ? \App\Support\Formato::fechaHumana($inventario->fecha_ingreso) : '—' }}</dd>

            <dt class="col-sm-4">Descripción</dt>
            <dd class="col-sm-8">{{ $inventario->descripcion ?: '—' }}</dd>
        </dl>
    </div>
</div>

@endsection
