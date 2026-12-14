@extends('layouts.layout')

@section('content')



<x-page-header titulo="Editar Notificación" />
@include('notificaciones.form', ['action' => route('notificaciones.update', $notificacion->id), 'method' => 'PUT'])
@endsection
