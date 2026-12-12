{{--
    Monto en las tres monedas: dólares (base) y su equivalente en bolívares y
    pesos, cada uno con la tasa de la fecha del registro.

    Uso:
      @include('parciales.monto', ['usd' => 100, 'fecha' => $compra->fecha])
      @include('parciales.monto', ['montos' => $resumenTotales])
--}}
@php
    $tres = $montos ?? \App\Support\Moneda::equivalentes((float) ($usd ?? 0), $fecha ?? null);
@endphp

<span class="monto-triple">
    <strong>${{ number_format((float) ($tres['usd'] ?? 0), 2, ',', '.') }}</strong>
    <span class="text-muted small d-block">
        Bs {{ isset($tres['ves']) && $tres['ves'] !== null ? number_format((float) $tres['ves'], 2, ',', '.') : '—' }}
        · COP$ {{ isset($tres['cop']) && $tres['cop'] !== null ? number_format((float) $tres['cop'], 2, ',', '.') : '—' }}
        @if(! empty($tres['sin_tasa']))
            · <span title="Registros sin tasa para su fecha">{{ $tres['sin_tasa'] }} sin tasa</span>
        @endif
    </span>
</span>
