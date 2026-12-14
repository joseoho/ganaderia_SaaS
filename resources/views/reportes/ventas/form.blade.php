@extends('layouts.layout')
@section('title', 'Reporte de ventas')

@section('content')

<x-page-header titulo="Reporte de ventas" subtitulo="Ventas del periodo, con su moneda y el equivalente en dolares." />

@include('parciales.rango-fechas', ['accion' => route('reportes.ventas.generar')])

@endsection