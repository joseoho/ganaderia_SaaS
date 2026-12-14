@extends('layouts.layout')
@section('title', 'Registrar animal')

@section('content')

<x-page-header titulo="Registrar animal" subtitulo="Ficha de un animal nuevo en el hato." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('animales.store') }}">
            @csrf

            @include('animales.form')

            @include('parciales.form-acciones', ['cancelar' => route('animales.index'), 'textoBoton' => 'Guardar animal'])
        </form>
    </div>
</div>

@endsection