@extends('layouts.layout')
@section('title', 'Editar gasto')

@section('content')
    @include('gastos.form', ['gasto' => $gasto])
@endsection