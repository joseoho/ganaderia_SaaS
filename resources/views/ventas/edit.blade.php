@extends('layouts.layout')
@section('title', 'Editar venta')

@section('content')

<x-page-header titulo="Editar venta" :subtitulo="$venta->cliente" />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('ventas.update', $venta->id) }}">
            @csrf
            @method('PUT')

            @include('ventas.form', ['venta' => $venta])

            @include('parciales.form-acciones', ['cancelar' => route('ventas.index'), 'textoBoton' => 'Actualizar venta'])
        </form>
    </div>
</div>

@endsection
