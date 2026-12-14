@props(['titulo', 'subtitulo' => null])

{{--
    Encabezado único de página: título, subtítulo opcional y acciones a la
    derecha. Reemplaza la mezcla de <h1>/<h2> con botones sueltos.
--}}
<div class="page-header">
    <div>
        <h1>{{ $titulo }}</h1>
        @if($subtitulo)
            <p class="page-subtitulo">{{ $subtitulo }}</p>
        @endif
    </div>

    @if(trim((string) $slot) !== '')
        <div class="page-acciones">{{ $slot }}</div>
    @endif
</div>