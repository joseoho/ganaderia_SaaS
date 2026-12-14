@extends('layouts.layout')

@section('content')


<x-page-header titulo="Detalle de Notificación" />
<p><strong>Mensaje:</strong> {{ $notificacion->mensaje }}</p>
<p><strong>Tipo:</strong> {{ $notificacion->tipo }}</p>
<p><strong>Fecha:</strong> {{ \App\Support\Formato::fecha($notificacion->fecha_envio) }}</p>
<p><strong>Estado:</strong> {{ $notificacion->estado }}</p>
<a href="{{ route('notificaciones.index') }}" class="btn btn-secondary">Volver</a>
@endsection
