@extends('layouts.layout')
@section('title', 'Registrar tratamiento')

@section('content')

<x-page-header titulo="Registrar tratamiento" subtitulo="Historial clinico: que se le dio, por que y hasta cuando." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('tratamientos.store') }}">
            @csrf

            @include('tratamientos.form')

            @include('parciales.form-acciones', ['cancelar' => route('tratamientos.index'), 'textoBoton' => 'Guardar tratamiento'])
        </form>
    </div>
</div>

@endsection