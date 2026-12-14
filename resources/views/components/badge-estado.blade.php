@props(['estado'])

@php
    $mapa = [
        'activo' => ['success', 'Activo'],
        'abierto' => ['primary', 'Abierto'],
        'cerrado' => ['secondary', 'Cerrado'],
        'pendiente' => ['warning', 'Pendiente'],
        'pagado' => ['success', 'Pagado'],
        'aprobado' => ['success', 'Aprobado'],
        'rechazado' => ['danger', 'Rechazado'],
        'vendido' => ['secondary', 'Vendido'],
        'muerto' => ['dark', 'Muerto'],
        'en_pastoreo' => ['info', 'En pastoreo'],
        'vencida' => ['danger', 'Vencida'],
    ];
    [$color, $texto] = $mapa[$estado] ?? ['secondary', ucfirst(str_replace('_', ' ', (string) $estado))];
@endphp

<span class="badge bg-{{ $color }}">{{ $texto }}</span>