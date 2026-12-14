@extends('layouts.layout')
@section('title', 'Editar animal')

@section('content')

<x-page-header titulo="Editar animal" :subtitulo="$animal->codigo_interno" />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('animales.update', $animal->id) }}">
            @csrf
            @method('PUT')

            @include('animales.form')

            @include('parciales.form-acciones', ['cancelar' => route('animales.index'), 'textoBoton' => 'Actualizar animal'])
        </form>
    </div>
</div>

@endsection