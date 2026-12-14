@extends('layouts.layout')

@section('content')


<x-page-header titulo="Crear Notificación" />
@include('notificaciones.form', ['action' => route('notificaciones.store'), 'method' => 'POST'])
@endsection
