@extends('layouts.layout')
@section('title', 'Registrar venta')

@section('content')

<x-page-header titulo="Registrar venta" subtitulo="Leche, carne o animales que salen de la finca a nombre de un cliente." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('ventas.store') }}">
            @csrf

            @include('ventas.form', ['venta' => null])

            @include('parciales.form-acciones', ['cancelar' => route('ventas.index'), 'textoBoton' => 'Guardar venta'])
        </form>
    </div>
</div>

@endsection
