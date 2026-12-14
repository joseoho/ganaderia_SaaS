@extends('layouts.layout')
@section('title', 'Reporte de carne')

@section('content')

<x-page-header titulo="Reporte de carne" subtitulo="Pesajes del periodo, kilos ganados y ganancia diaria promedio." />

@include('parciales.rango-fechas', ['accion' => route('reportes.carne.generar')])

@endsection