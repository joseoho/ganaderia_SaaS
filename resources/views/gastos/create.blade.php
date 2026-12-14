@extends('layouts.layout')
@section('title', 'Registrar gasto')

@section('content')
    @include('gastos.form', ['gasto' => new \App\Models\Gastos()])
@endsection