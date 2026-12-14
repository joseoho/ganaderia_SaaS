@props(['etiqueta', 'valor' => null, 'pista' => null, 'color' => null])

{{-- Tarjeta de indicador: mismo tamaño y jerarquía en todos los tableros. --}}
<div class="kpi-card">
    <div class="kpi-etiqueta">{{ $etiqueta }}</div>
    @if($valor !== null)<div class="kpi-valor {{ $color }}">{{ $valor }}</div>@endif
    @if(isset($slot) && trim((string) $slot) !== '')
        {{ $slot }}
    @endif
    @if($pista)
        <div class="small text-muted">{{ $pista }}</div>
    @endif
</div>