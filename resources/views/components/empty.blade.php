@props(['mensaje' => 'Todavía no hay registros.', 'icono' => 'inbox', 'accion' => null])

{{-- Estado vacío uniforme: qué pasa y qué hacer, sin tablas en blanco. --}}
<div class="empty-state">
    <i class="fas fa-{{ $icono }}"></i>
    <p class="mb-2">{{ $mensaje }}</p>
    @if($accion)
        {{ $accion }}
    @endif
</div>