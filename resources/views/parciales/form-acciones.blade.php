{{--
    Pie comun de todos los formularios: cancelar a la izquierda y guardar a la
    derecha. Se usa con los mismos nombres en create y edit.
--}}
@php($textoBoton = $textoBoton ?? 'Guardar')
<div class="form-acciones d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
    <a href="{{ $cancelar }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Cancelar
    </a>
    <button type="submit" class="btn btn-success">
        <i class="fas fa-check me-1"></i> {{ $textoBoton }}
    </button>
</div>
