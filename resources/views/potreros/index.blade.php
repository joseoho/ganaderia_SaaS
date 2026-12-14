@extends('layouts.layout')
@section('title', 'Potreros')

@section('content')

<x-page-header titulo="Potreros" subtitulo="Ocupación, descanso y carga animal de cada potrero.">
    <a href="{{ route('potreros.create') }}" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Nuevo potrero
    </a>
</x-page-header>

<div class="card">
    <div class="table-responsive">
        <table class="table table-app align-middle mb-0">
            <thead>
                <tr>
                    <th>Potrero</th>
                    <th class="numero">Tamaño</th>
                    <th>Pasto</th>
                    <th>Estado</th>
                    <th class="numero">Animales dentro</th>
                    <th class="numero">Animales/ha</th>
                    <th>Último descanso</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($potreros as $p)
                @php
                    $dentro = (int) $p->animales_dentro;
                    $hectareas = (float) $p->tamano;
                    $porHectarea = $hectareas > 0 ? round($dentro / $hectareas, 2) : null;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $p->nombre }}</td>
                    <td class="numero text-nowrap">{{ number_format($hectareas, 2, ',', '.') }} ha</td>
                    <td class="small">{{ $p->tipo_pasto }}</td>
                    <td><x-badge-estado :estado="$p->estado" /></td>
                    <td class="numero">{{ $dentro }}</td>
                    <td class="numero">{{ $porHectarea !== null ? number_format($porHectarea, 2, ',', '.') : '—' }}</td>
                    <td class="text-nowrap">
                        {{ $p->fecha_ultimo_descanso ? \App\Support\Formato::fechaHumana($p->fecha_ultimo_descanso) : '—' }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('potreros.show', $p->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver ficha y labores">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('potreros.edit', $p->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-empty mensaje="Todavía no hay potreros. Crea el primero para organizar la rotación."
                                 icono="seedling" />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="small text-muted mt-3 mb-0">
    Las labores de cada potrero (fumigación, arreglo, fertilización, siembra) y el historial de
    rotaciones están en la ficha del potrero, con el botón <strong>Ver</strong>.
</p>

@endsection
