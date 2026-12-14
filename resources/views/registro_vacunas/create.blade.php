@extends('layouts.layout')
@section('title', 'Registrar vacuna')

@section('content')

<x-page-header titulo="Registrar vacuna" subtitulo="Cada dosis con su lote, proveedor y proxima dosis." />

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('registro_vacunas.store') }}">
            @csrf

            @include('registro_vacunas.form')

            @include('parciales.form-acciones', ['cancelar' => route('registro_vacunas.index'), 'textoBoton' => 'Guardar vacuna'])
        </form>
    </div>
</div>

@endsection