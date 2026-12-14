@extends('layouts.layout')
@section('title', 'Reporte de compras')

@section('content')

<x-page-header titulo="Reporte de compras" subtitulo="Compras a proveedores en un rango de fechas, con su moneda y el equivalente en dolares." />

@include('parciales.rango-fechas', ['accion' => route('reportes.compras.generar')])

@endsection