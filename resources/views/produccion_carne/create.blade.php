@extends('layouts.layout')
@section('title', 'Registrar pesaje')

@section('content')

<x-page-header titulo="Registrar pesaje" subtitulo="Un pesaje por animal y fecha; la ganancia se recalcula sola." />

<div class="container">
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0">Registrar pesaje</h4>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('produccion.store') }}">
                @csrf

                @include('produccion_carne.form')

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('produccion.index') }}" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-success">Guardar pesaje</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
