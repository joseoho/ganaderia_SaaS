{{--
    Un solo lugar para los mensajes del sistema: errores de validación, éxito,
    aviso e información. Antes cada vista traía su propio bloque y se veían dos
    estilos distintos en la misma pantalla.
--}}

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show alert-permanent" role="alert">
        <div class="d-flex">
            <i class="fas fa-triangle-exclamation mt-1 me-2"></i>
            <div>
                <strong>Revisa lo siguiente:</strong>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
@endif

@foreach(['success' => ['check-circle', 'listo'], 'warning' => ['circle-exclamation', 'Atención'], 'info' => ['circle-info', 'Información']] as $tipo => $config)
    @if(session($tipo))
        <div class="alert alert-{{ $tipo }} alert-dismissible fade show" role="alert">
            <i class="fas fa-{{ $config[0] }} me-2"></i>{{ session($tipo) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
@endforeach
