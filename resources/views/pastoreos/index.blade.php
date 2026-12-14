@extends('layouts.layout')
@section('title', 'Ganado por negocio')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Ganado por negocio" />
    <a href="{{ route('pastoreos.create') }}" class="btn btn-success">Nuevo negocio</a>
</div>
<p class="text-muted">
    Animales entregados a un tercero que los ceba («a partir pasto»). Se compara el peso de entrega con
    el de salida y la ganancia se reparte. Mientras dura, el animal queda en pastoreo y no se vende.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-app">
            <thead class="table-light">
                <tr>
                    <th>Inicio</th>
                    <th>Tercero</th>
                    <th>Modalidad</th>
                    <th class="text-center">Animales</th>
                    <th class="text-end">Kg ganados</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($pastoreos as $pastoreo)
                @php($liq = $liquidaciones[$pastoreo->id])
                <tr>
                    <td>{{ \App\Support\Formato::fechaHumana($pastoreo->fecha_inicio) }}</td>
                    <td>
                        {{ $pastoreo->tercero }}
                        @if($pastoreo->telefono)<div class="small text-muted">{{ $pastoreo->telefono }}</div>@endif
                    </td>
                    <td class="small">
                        {{ \App\Models\Pastoreo::MODALIDADES[$pastoreo->modalidad] ?? $pastoreo->modalidad }}
                        <div class="text-muted">
                            @if($pastoreo->modalidad === \App\Models\Pastoreo::MODALIDAD_PORCENTAJE)
                                Dueño {{ number_format((float) $pastoreo->porcentaje_dueno, 0) }}%
                            @else
                                ${{ number_format((float) $pastoreo->precio_kilo_servicio, 2, ',', '.') }}/kg al cuidador
                            @endif
                        </div>
                    </td>
                    <td class="text-center">{{ $pastoreo->animales_count }}</td>
                    <td class="text-end">{{ number_format($liq['kilos_ganados'], 1, ',', '.') }}</td>
                    <td>
                        @if($pastoreo->estaAbierto())
                            <span class="badge bg-primary">Abierto</span>
                        @else
                            <span class="badge bg-secondary">Cerrado</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('pastoreos.show', $pastoreo) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @if($pastoreo->estaAbierto())
                            <form method="POST" action="{{ route('pastoreos.destroy', $pastoreo) }}" class="d-inline"
                                  onsubmit="return confirm('¿Eliminar el negocio? Los animales quedarán activos.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Todavía no hay negocios de pastoreo. Crea el primero con «Nuevo negocio».
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
