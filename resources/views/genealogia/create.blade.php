@extends('layouts.layout')
@section('title', 'Registrar Genealogía')

@section('content')
<x-page-header titulo="Registrar Genealogía" />

<div class="card shadow-sm">
    <div class="card-body">

        <form action="{{ route('genealogia.store') }}" method="POST">
            @csrf

                @include('genealogia.form')

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('genealogia.index') }}" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-success">Guardar Registro</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection