@extends('layouts.layout')
@section('title', 'Registrar insumo')

@section('content')

<x-page-header titulo="Registrar insumo" subtitulo="Alimento, medicina o herramientas con su minimo de existencia." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('inventario.store') }}">
            @csrf

            @include('inventario_insumos.form')

            @include('parciales.form-acciones', ['cancelar' => route('inventario.index'), 'textoBoton' => 'Guardar insumo'])
        </form>
    </div>
</div>

@endsection