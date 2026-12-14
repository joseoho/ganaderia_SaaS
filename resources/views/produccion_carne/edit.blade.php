@extends('layouts.layout')
@section('title', 'Editar pesaje')

@section('content')

<x-page-header titulo="Editar pesaje" subtitulo="Al corregir la fecha o el peso se recalcula la cadena." />

<div class="container">
    <div class="card shadow">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0">Editar pesaje · {{ $produccion->animal?->codigo_interno }}</h4>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('produccion.update', $produccion->id) }}" method="POST">
                @csrf
                @method('PUT')

                @include('produccion_carne.form')

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('produccion.index') }}" class="btn btn-secondary">Cancelar</a>
                    <button class="btn btn-primary">Actualizar pesaje</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
