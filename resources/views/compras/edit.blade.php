@extends('layouts.layout')
@section('title', 'Editar compra')

@section('content')

<x-page-header titulo="Editar compra" :subtitulo="$compra->proveedor" />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('compras.update', $compra->id) }}">
            @csrf
            @method('PUT')

            @include('compras.form', ['compra' => $compra])

            @include('parciales.form-acciones', ['cancelar' => route('compras.index'), 'textoBoton' => 'Actualizar compra'])
        </form>
    </div>
</div>

@endsection
