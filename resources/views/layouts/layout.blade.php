<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- PWA: se instala en el celular y abre sin conexión lo ya visitado. --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#198754">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/bobinonet.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Ganadería">

    <title>@yield('title') · Control Ganadero</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body>

<a class="saltar-contenido" href="#contenido">Saltar al contenido</a>

@php
    $usuario = auth()->user();
    $finca = $usuario?->inquilino;
    $avisosPendientes = $usuario?->notificaciones()->where('estado', 'pendiente')->count() ?? 0;
    $puedeVerDinero = (bool) $usuario?->puede(\App\Enums\Permiso::DineroVer);
@endphp

<header class="app-topbar sticky-top d-flex align-items-center gap-2 px-3 py-2">
    <button class="btn btn-icono d-md-none" type="button" data-bs-toggle="collapse"
            data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Abrir menú">
        <i class="fas fa-bars"></i>
    </button>

    <a href="{{ route('dashboard') }}" class="app-marca d-flex align-items-center gap-2 text-decoration-none">
        <img src="{{ asset('assets/images/bobinonet.png') }}" alt="" height="28">
        <span class="d-none d-sm-inline">Control Ganadero</span>
    </a>

    @if($finca)
        <span class="app-finca text-truncate d-none d-md-inline">{{ $finca->nombre }}</span>
    @endif

    <div class="ms-auto d-flex align-items-center gap-2">
        <a href="{{ route('notificaciones.index') }}" class="btn btn-icono position-relative" aria-label="Notificaciones">
            <i class="fas fa-bell"></i>
            @if($avisosPendientes > 0)
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    {{ $avisosPendientes }}
                </span>
            @endif
        </a>

        <div class="dropdown">
            <button class="btn btn-icono d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-circle-user"></i>
                <span class="d-none d-sm-inline small">{{ $usuario?->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <span class="dropdown-item-text small text-muted">
                        {{ $usuario?->rol }}@if($finca) · {{ $finca->nombre }}@endif
                    </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="{{ route('suscripcion.index') }}">
                        <i class="fas fa-credit-card me-2"></i>Suscripción
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item" type="submit">
                            <i class="fas fa-right-from-bracket me-2"></i>Cerrar sesión
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<div class="container-fluid">
    <div class="row g-0">

        {{-- Menú lateral, agrupado por lo que hace el usuario --}}
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block app-sidebar sidebar collapse">
            <div class="position-sticky pt-2 pb-4">
                <ul class="nav flex-column px-2">

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="fas fa-gauge-high"></i> Panel
                        </a>
                    </li>

                    <li class="nav-seccion">Animales</li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('animales*') ? 'active' : '' }}" href="/animales">
                            <i class="fas fa-cow"></i> Animales
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('lotes*') ? 'active' : '' }}" href="{{ route('lotes.index') }}">
                            <i class="fas fa-layer-group"></i> Lotes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('potreros*') ? 'active' : '' }}" href="/potreros">
                            <i class="fas fa-seedling"></i> Potreros
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('animales/etiquetas*') ? 'active' : '' }}" href="{{ url('/animales/etiquetas') }}">
                            <i class="fas fa-qrcode"></i> Etiquetas QR
                        </a>
                    </li>
                    @if($finca?->tieneModulo('genealogia'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('genealogia*') ? 'active' : '' }}" href="/genealogia">
                                <i class="fas fa-sitemap"></i> Genealogía
                            </a>
                        </li>
                    @endif
                    @if($finca?->tieneModulo('pastoreo'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('pastoreos*') ? 'active' : '' }}" href="{{ route('pastoreos.index') }}">
                                <i class="fas fa-handshake"></i> Ganado por negocio
                            </a>
                        </li>
                    @endif

                    <li class="nav-seccion">Producción</li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('leche.tanque.*') ? 'active' : '' }}" href="{{ route('leche.tanque.index') }}">
                            <i class="fas fa-bucket"></i> Ordeño del día
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('leche.control.*') ? 'active' : '' }}" href="{{ route('leche.control.index') }}">
                            <i class="fas fa-clipboard-check"></i> Control lechero
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('produccion*') ? 'active' : '' }}" href="/produccion">
                            <i class="fas fa-weight-hanging"></i> Pesajes de carne
                        </a>
                    </li>
                    @if($finca?->tieneModulo('aves'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('aves*') ? 'active' : '' }}" href="{{ route('aves.index') }}">
                                <i class="fas fa-egg"></i> Aves
                            </a>
                        </li>
                    @endif

                    <li class="nav-seccion">Reproducción y sanidad</li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('palpados.*') ? 'active' : '' }}" href="{{ route('palpados.index') }}">
                            <i class="fas fa-hand-paper"></i> Palpados
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('partos.*') ? 'active' : '' }}" href="{{ route('partos.index') }}">
                            <i class="fas fa-baby"></i> Partos y destete
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('reproduccion*') ? 'active' : '' }}" href="/reproduccion">
                            <i class="fas fa-heart-pulse"></i> Servicios
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('tratamientos*') ? 'active' : '' }}" href="/tratamientos">
                            <i class="fas fa-stethoscope"></i> Tratamientos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('registro_vacunas*') ? 'active' : '' }}" href="/registro_vacunas">
                            <i class="fas fa-syringe"></i> Vacunas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('inventario*') ? 'active' : '' }}" href="/inventario">
                            <i class="fas fa-boxes-stacked"></i> Inventario
                        </a>
                    </li>

                    @if($puedeVerDinero)
                        <li class="nav-seccion">Dinero</li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('compras*') ? 'active' : '' }}" href="/compras">
                                <i class="fas fa-cart-shopping"></i> Compras
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('ventas*') ? 'active' : '' }}" href="/ventas">
                                <i class="fas fa-cash-register"></i> Ventas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('gastos*') ? 'active' : '' }}" href="/gastos">
                                <i class="fas fa-wallet"></i> Gastos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('leche.arrime.*') ? 'active' : '' }}" href="{{ route('leche.arrime.index') }}">
                                <i class="fas fa-truck"></i> Arrime de leche
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('movimientos.*') ? 'active' : '' }}" href="{{ route('movimientos.index') }}">
                                <i class="fas fa-scale-balanced"></i> Ingresos y egresos
                            </a>
                        </li>
                    @endif

                    <li class="nav-seccion">Informes</li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reportes.leche_tanque') ? 'active' : '' }}" href="{{ route('reportes.leche_tanque') }}">
                            <i class="fas fa-file-invoice"></i> Reporte de leche
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reportes.dashboard') || request()->is('dashboard-reportes*') ? 'active' : '' }}" href="/dashboard-reportes">
                            <i class="fas fa-chart-line"></i> Tablero de reportes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reporte.general') ? 'active' : '' }}" href="{{ route('reporte.general') }}">
                            <i class="fas fa-file-lines"></i> Reporte general
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('resumen.*') ? 'active' : '' }}" href="{{ route('resumen.index') }}">
                            <i class="fas fa-share-nodes"></i> Resumen del día
                        </a>
                    </li>

                    <li class="nav-seccion">Administración</li>
                    <li class="nav-item">
                        <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('notificaciones.*') ? 'active' : '' }}" href="{{ route('notificaciones.index') }}">
                            <span><i class="fas fa-bell"></i> Notificaciones</span>
                            @if($avisosPendientes > 0)
                                <span class="badge bg-danger rounded-pill">{{ $avisosPendientes }}</span>
                            @endif
                        </a>
                    </li>
                    @can('usuarios.gestionar')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">
                                <i class="fas fa-users-gear"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('configuracion.*') ? 'active' : '' }}" href="{{ route('configuracion.index') }}">
                                <i class="fas fa-sliders"></i> Configuración
                            </a>
                        </li>
                    @endcan
                    @can('auditoria.ver')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('auditoria.*') ? 'active' : '' }}" href="{{ route('auditoria.index') }}">
                                <i class="fas fa-clock-rotate-left"></i> Auditoría
                            </a>
                        </li>
                    @endcan
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('suscripcion.*') ? 'active' : '' }}" href="{{ route('suscripcion.index') }}">
                            <i class="fas fa-credit-card"></i> Suscripción
                        </a>
                    </li>
                    @can('datos.importar')
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->is('importar*') ? 'active' : '' }}" href="#" id="menuImportar" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-file-import"></i> Importar datos
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="menuImportar">
                                <li><a class="dropdown-item" href="{{ route('import.animales.form') }}">Animales</a></li>
                                <li><a class="dropdown-item" href="{{ route('import.produccion.form', ['tipo' => 'leche']) }}">Producción de leche</a></li>
                                <li><a class="dropdown-item" href="{{ route('import.produccion.form', ['tipo' => 'carne']) }}">Producción de carne</a></li>
                                <li><a class="dropdown-item" href="{{ route('import.compras.form') }}">Compras</a></li>
                                <li><a class="dropdown-item" href="{{ route('import.ventas.form') }}">Ventas</a></li>
                            </ul>
                        </li>
                    @endcan
                </ul>
            </div>
        </nav>

        <main id="contenido" class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-3">
            @include('parciales.mensajes')

            @if($finca?->esDemo())
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 alert-permanent">
                    <div>
                        <strong><i class="fas fa-flask me-1"></i> Esta ganadería tiene datos de ejemplo.</strong>
                        Están para que veas cómo funciona el sistema. Cuando cargues los tuyos, bórralos
                        para que los informes sean reales.
                    </div>
                    @can('registros.eliminar')
                        <form method="POST" action="{{ route('demo.vaciar') }}"
                              onsubmit="return confirm('Se borrarán TODOS los datos de esta ganadería: animales, potreros, producción y finanzas. Las cuentas de usuario se conservan. ¿Seguir?')">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger">Borrar datos de ejemplo</button>
                        </form>
                    @endcan
                </div>
            @endif

            @if($finca !== null && ! $finca->tieneSuscripcionVigente())
                <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2 alert-permanent">
                    <div>
                        <strong><i class="fas fa-lock me-1"></i> La suscripción venció.</strong>
                        La finca está en <strong>modo lectura</strong>: puedes consultar y exportar todo,
                        pero no registrar nada nuevo.
                    </div>
                    <a href="{{ route('suscripcion.index') }}" class="btn btn-sm btn-light">Ver suscripción</a>
                </div>
            @elseif($finca?->suscripcionActual()?->estaPorVencer(5))
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong><i class="fas fa-clock me-1"></i> Tu suscripción vence pronto.</strong>
                        Quedan {{ $finca->suscripcionActual()->diasRestantes() }} días.
                    </div>
                    <a href="{{ route('suscripcion.index') }}" class="btn btn-sm btn-outline-dark">Renovar</a>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Las alertas informativas se cierran solas; las de error y los avisos
    // permanentes se quedan hasta que el usuario los cierre.
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function (alerta) {
                bootstrap.Alert.getOrCreateInstance(alerta).close();
            });
        }, 6000);
    });

    // U5: en pantalla angosta cada celda muestra su etiqueta (el texto del <th>).
    // Se calcula aqui para no repetirla en 15 tablas.
    document.querySelectorAll('.table-app').forEach(function (tabla) {
        var encabezados = Array.prototype.map.call(tabla.querySelectorAll('thead th'), function (th) {
            return th.textContent.trim();
        });
        tabla.querySelectorAll('tbody tr').forEach(function (fila) {
            var celdas = fila.querySelectorAll('td');
            if (celdas.length <= 1) return;
            // Se ignoran las filas ocultas del estado vacio.
            if (fila.querySelector('[colspan]')) return;
            celdas.forEach(function (celda, i) {
                celda.setAttribute('data-etiqueta', encabezados[i] || '');
            });
        });
    });

    // El enlace del menu donde estas se anuncia como pagina actual al lector de pantalla.
    document.querySelectorAll('.app-sidebar .nav-link.active').forEach(function (enlace) {
        enlace.setAttribute('aria-current', 'page');
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>

@stack('scripts')
</body>
</html>
