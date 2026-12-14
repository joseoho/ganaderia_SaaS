@props(['etiqueta', 'valor', 'pista' => null, 'color' => null])

{{-- Tarjeta de indicador: mismo tamaño y jerarquía en todos los tableros. --}}
<div class="kpi-card">
    <div class="kpi-etiqueta">{{ $etiqueta }}</div>
    <div class="kpi-valor {{ $color }}">{{ $valor }}</div>
    @if($pista)
        <div class="small text-muted">{{ $pista }}</div>
    @endif
</div>