@extends('layouts.layout')
@section('title', 'Reporte de gastos')

@section('content')

<x-page-header titulo="Reporte de gastos" subtitulo="Gastos operativos del periodo, con su equivalente en dolares." />

@include('parciales.rango-fechas', ['accion' => route('reportes.gastos.generar')])

@endsection