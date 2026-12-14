@extends('layouts.layout')
@section('title', 'Registrar compra')

@section('content')

<x-page-header titulo="Registrar compra" subtitulo="Una compra tiene proveedor. Un gasto es el costo de operar la finca." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('compras.store') }}">
            @csrf

            @include('compras.form', ['compra' => null])

            @include('parciales.form-acciones', ['cancelar' => route('compras.index'), 'textoBoton' => 'Guardar compra'])
        </form>
    </div>
</div>

@endsection
