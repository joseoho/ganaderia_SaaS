@extends('layouts.layout')
@section('title', 'Aves')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Aves" />
    <a href="{{ route('aves.create') }}" class="btn btn-success">Nuevo galpón y lote</a>
</div>
<p class="text-muted">
    Galpones y lotes de aves con su parte diario. Se anota por lote (huevos, muertes, alimento y
    peso), no ave por ave.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-app">
            <thead class="table-light">
                <tr>
                    <th>Lote</th>
                    <th>Galpón</th>
                    <th>Tipo</th>
                    <th class="text-end">Aves vivas</th>
                    <th class="text-end">Mortalidad</th>
                    <th class="text-end">Huevos</th>
                    <th class="text-end">Postura</th>
                    <th class="text-end">Conversión</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($lotes as $lote)
                @php($r = $resumenes[$lote->id])
                <tr>
                    <td>{{ $lote->nombre }}</td>
                    <td class="small">{{ $lote->galpon?->nombre ?? '—' }}</td>
                    <td class="small">{{ $tipos[$lote->tipo] ?? $lote->tipo }}</td>
                    <td class="text-end">{{ number_format($r['aves_vivas'], 0, ',', '.') }}</td>
                    <td class="text-end">
                        {{ number_format($r['mortalidad_pct'], 1, ',', '.') }}%
                        <div class="small text-muted">{{ $r['mortalidad_total'] }} aves</div>
                    </td>
                    <td class="text-end">{{ number_format($r['huevos'], 0, ',', '.') }}</td>
                    <td class="text-end">
                        {{ $r['postura_pct'] !== null ? number_format($r['postura_pct'], 1, ',', '.').'%' : '—' }}
                    </td>
                    <td class="text-end">{{ $r['conversion'] !== null ? number_format($r['conversion'], 2, ',', '.') : '—' }}</td>
                    <td>
                        @if($lote->estaActivo())
                            <span class="badge bg-success">Activo</span>
                        @else
                            <span class="badge bg-secondary">Cerrado</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('aves.show', $lote) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">
                        Todavía no hay lotes de aves. Crea el primero con «Nuevo galpón y lote».
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
