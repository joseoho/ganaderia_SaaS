@extends('layouts.layout')
@section('title', 'Reporte de potreros')

@section('content')

<x-page-header titulo="Reporte de potreros" subtitulo="Entradas de animales a cada potrero en el rango de fechas." />

@include('parciales.rango-fechas', ['accion' => route('reportes.potreros.generar')])

@endsection