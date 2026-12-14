@extends('layouts.layout')
@section('title', 'Reporte de leche por animal')

@section('content')

<x-page-header titulo="Reporte de leche por animal" subtitulo="Litros por vaca y turno en un rango de fechas." />

@include('parciales.rango-fechas', ['accion' => route('reportes.leche.generar')])

@endsection