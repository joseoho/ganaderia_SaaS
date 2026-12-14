<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- PWA: se puede instalar en el celular y abre sin conexión las pantallas ya visitadas. --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#198754">
    <link rel="apple-touch-icon" href="/assets/images/bobinonet.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Ganadería">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title') | CONTROL GANADERO SaaS</title>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- jQuery UI (para datepicker) -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/ui/1.13.1/jquery-ui.min.js"></script>
    
    <!-- Bootstrap 5 (Solo una vez) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Estilos personalizados -->
    @if(file_exists(public_path('css/dashboard.css')))
        <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
    @endif
    
    @stack('styles')
</head>
<body>
    <header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">
            USUARIO: {{ Auth::user()->name }}
        </a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <input class="form-control form-control-dark w-100" value="GANADERIA: {{ Auth::user()->inquilino->nombre }}" type="text" readonly>
        <input value="{{ Auth::user()->inquilino->id }}" type="hidden" readonly>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap">
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
                <a class="nav-link px-3" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page" href="/dashboard">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        
                        <!-- Opciones principales -->
                        <li class="nav-item">
                            <a class="nav-link" href="/animales">
                                <i class="fas fa-wine-bottle"></i> Animales
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/produccion">
                                <i class="fas fa-drumstick-bite"></i> Producción Carnes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('leche.tanque.index') }}">
                                <i class="fas fa-wine-bottle"></i> Ordeño (tanque)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('leche.control.index') }}">
                                <i class="fas fa-clipboard-list"></i> Control lechero
                            </a>
                        </li>
                        @can('dinero.ver')
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('leche.arrime.index') }}">
                                    <i class="fas fa-truck"></i> Arrime de leche
                                </a>
                            </li>
                        @endcan
                        
                        <!-- Dinero: solo quien tiene el permiso (ver MatrizDePermisos) -->
                       {{-- Compras y gastos son dos cosas distintas: una compra
                             tiene proveedor y un gasto tiene categoria. --}}
                        @can('dinero.ver')
                            <li class="nav-item">
                                <a class="nav-link" href="/compras">
                                    <i class="fas fa-shopping-cart"></i> Compras
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/gastos">
                                    <i class="fas fa-wallet"></i> Gastos
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/ventas">
                                    <i class="fas fa-cash-register"></i> Ventas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('movimientos.index') }}">
                                    <i class="fas fa-balance-scale"></i> Ingresos y egresos
                                </a>
                            </li>
                        @endcan
                            {{-- <li class="nav-item">
                                <a class="nav-link" href="/movilizaciones">
                                    <i class="fas fa-truck-moving"></i> Movilizaciones
                                </a>
                            </li> --}}
                            <li class="nav-item">
                                <a class="nav-link" href="/potreros">
                                    <i class="fas fa-truck-moving"></i> Potreros/Rotacion
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/reproduccion">
                                    <i class="fas fa-baby"></i> Reproducción
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/inventario">
                                    <i class="fas fa-boxes"></i> Inventario Insumos
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/tratamientos">
                                    <i class="fas fa-stethoscope"></i> Tratamientos
                                </a>
                            </li>
                            {{-- <li class="nav-item">
                                <a class="nav-link" href="/vacunas">
                                    <i class="fas fa-syringe"></i> Vacunas
                                </a>
                            </li> --}}
                            {{-- <li class="nav-item">
                                <a class="nav-link" href="/reporte-general">
                                    <i class="fas fa-chart-bar"></i> Reportes
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/reporte-general/animal">
                                    <i class="fas fa-chart-bar"></i> Reportes por Animal
                                </a>
                            </li> --}}
                            {{-- <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="reportesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Reportes
                                </a>

                                <ul class="dropdown-menu" aria-labelledby="reportesDropdown">

                                    <li>
                                        <a class="dropdown-item" href="{{ route('reportes.leche_tanque') }}">
                                        🥛 Reporte de leche (mes)
                                    </a>
                                    <a class="dropdown-item" href="{{ route('leche.tanque.index') }}">
                                        🪣 Ordeño del día
                                    </a>
                                                                        <a class="dropdown-item" href="{{ route('reporte.general') }}">
                                            📄 Reporte General
                                        </a>
                                    </li>

                                    <li>
                                        <a class="dropdown-item" href="{{ route('reporte.porfechas') }}">
                                            📅 Reporte Mensual
                                        </a>
                                    </li>

                                    <li>
                                        <a class="dropdown-item" href="{{ route('reporte.general.animal.select') }}">
                                            🐄 Reporte por Animal
                                        </a>
                                    </li>

                                </ul>
                            </li> --}}
                            
                            
                            <!-- Gestión -->
                            {{-- Avisos: los de vencimiento de la suscripción y los del
                                 pago (aprobado o rechazado) se crean aquí. --}}
                            @php($avisosPendientes = auth()->user()?->notificaciones()->where('estado', 'pendiente')->count() ?? 0)
                            <li class="nav-item">
                                <a class="nav-link d-flex justify-content-between align-items-center" href="{{ route('notificaciones.index') }}">
                                    <span><i class="fas fa-bell"></i> Notificaciones</span>
                                    @if($avisosPendientes > 0)
                                        <span class="badge bg-danger rounded-pill">{{ $avisosPendientes }}</span>
                                    @endif
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('palpados.index') }}">
                                    <i class="fas fa-hand-paper"></i> Palpados
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('partos.index') }}">
                                    <i class="fas fa-baby"></i> Partos y destete
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('lotes.index') }}">
                                    <i class="fas fa-layer-group"></i> Lotes
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('resumen.index') }}">
                                    <i class="fas fa-share-alt"></i> Resumen del día
                                </a>
                            </li>
                            @if(auth()->user()?->inquilino?->tieneModulo('aves'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('aves.index') }}">
                                        <i class="fas fa-egg"></i> Aves
                                    </a>
                                </li>
                            @endif
                            @if(auth()->user()?->inquilino?->tieneModulo('pastoreo'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('pastoreos.index') }}">
                                        <i class="fas fa-handshake"></i> Ganado por negocio
                                    </a>
                                </li>
                            @endif
                            @if(auth()->user()?->inquilino?->tieneModulo('genealogia'))
                                <li class="nav-item">
                                    <a class="nav-link" href="/genealogia">
                                        <i class="fas fa-sitemap"></i> Genealogía
                                    </a>
                                </li>
                            @endif
                            <li class="nav-item">
                                <a class="nav-link" href="{{ url('/animales/etiquetas') }}">
                                    <i class="fas fa-barcode"></i> Etiquetas QR
                                </a>
                            </li>

                            {{-- Gestión de la gente: solo quien puede gestionar usuarios --}}
                            @can('usuarios.gestionar')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('usuarios.index') }}">
                                        <i class="fas fa-users-cog"></i> Usuarios
                                    </a>
                                </li>
                            @endcan
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('suscripcion.index') }}">
                                    <i class="fas fa-credit-card"></i> Suscripción
                                </a>
                            </li>
                            @can('usuarios.gestionar')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('configuracion.index') }}">
                                        <i class="fas fa-sliders-h"></i> Configuración
                                    </a>
                                </li>
                            @endcan

                       {{-- @endif --}}
                        
                        <!-- Para todos los usuarios -->
                        <li class="nav-item">
                            <a class="nav-link" href="/registro_vacunas">
                                <i class="fas fa-shield-alt"></i> Registro Vacunas
                            </a>
                        </li>
                        <!-- //////dashboard reportes -->
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page" href="/dashboard-reportes">
                                <i class="fas fa-tachometer-alt"></i> Dashboard Reportes
                            </a>
                        </li>
                      {{--  <li class="nav-item">
                            <a class="nav-link" href="{{ route('import.animales.upload') }}">
                                <i class="fas fa-file-import"></i> Importar datos
                            </a>
                        </li> --}}
                        @can('datos.importar')
                        <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" id="importMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-file-import"></i> Importar datos
    </a>
    <ul class="dropdown-menu" aria-labelledby="importMenu">

        <li>
            <a class="dropdown-item" href="{{ route('import.animales.form') }}">
                Importar Animales
            </a>
        </li>

        {{-- Producción son dos pantallas: la leche y la carne no comparten
             columnas, así que tampoco comparten menú. --}}
        <li>
            <a class="dropdown-item" href="{{ route('import.produccion.form', ['tipo' => 'leche']) }}">
                Importar Producción de leche
            </a>
        </li>

        <li>
            <a class="dropdown-item" href="{{ route('import.produccion.form', ['tipo' => 'carne']) }}">
                Importar Producción de carne
            </a>
        </li>

        <li>
            <a class="dropdown-item" href="{{ route('import.compras.form') }}">
                Importar Compras
            </a>
        </li>

        <li>
            <a class="dropdown-item" href="{{ route('import.ventas.form') }}">
                Importar Ventas
            </a>
        </li>

    </ul>
</li>
                        @endcan

                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div class="d-flex align-items-center">
                        <img src="{{ asset('assets/images/bobinonet.png') }}" style="height: 70px; width: auto; margin-right: 15px;" alt="Logo">
                        <h1 class="h2">@yield('page-title', 'Panel de Control')</h1>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        @yield('header-buttons')
                    </div>
                </div>

                <!-- Mensajes de Alerta (Aquí se muestran los errores y success) -->
                <div class="container mt-2">
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <h5 class="alert-heading">
                                <i class="fas fa-exclamation-triangle me-2"></i>¡Por favor corrige los siguientes errores!
                            </h5>
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    @if(session('info'))
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            {{ session('info') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                </div>

                <!-- Contenido de las vistas -->
                <div class="container-fluid">

                    {{-- Aviso de datos de ejemplo. Solo aparece en una ganadería
                         creada con --demo, hasta que se vacían. --}}
                    @if(auth()->user()?->inquilino?->esDemo())
                        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><i class="fas fa-flask me-1"></i> Esta ganadería tiene datos de ejemplo.</strong>
                                Están para que puedas ver cómo funciona el sistema (animales, producción, informes).
                                Cuando cargues los tuyos, bórralos para que los informes sean reales.
                            </div>

                            @can('registros.eliminar')
                                <form method="POST" action="{{ route('demo.vaciar') }}"
                                      onsubmit="return confirm('Se borrarán TODOS los datos de esta ganadería: animales, potreros, producción y finanzas. Las cuentas de usuario se conservan. ¿Seguir?')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">
                                        Borrar datos de ejemplo
                                    </button>
                                </form>
                            @endcan
                        </div>
                    @endif

                    {{-- Aviso de suscripción: vencida (solo lectura) o a punto de
                         vencer. Enlaza a la pantalla donde se sube el comprobante. --}}
                    @php($inquilinoActual = auth()->user()?->inquilino)
                    @if($inquilinoActual !== null && ! $inquilinoActual->tieneSuscripcionVigente())
                        <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><i class="fas fa-lock me-1"></i> La suscripción venció.</strong>
                                La finca está en <strong>modo lectura</strong>: puedes consultar y exportar todo,
                                pero no registrar nada nuevo.
                            </div>
                            <a href="{{ route('suscripcion.index') }}" class="btn btn-sm btn-light">Ver suscripción</a>
                        </div>
                    @elseif($inquilinoActual?->suscripcionActual()?->estaPorVencer(5))
                        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><i class="fas fa-clock me-1"></i> Tu suscripción vence pronto.</strong>
                                Quedan {{ $inquilinoActual->suscripcionActual()->diasRestantes() }} días.
                            </div>
                            <a href="{{ route('suscripcion.index') }}" class="btn btn-sm btn-outline-dark">Renovar</a>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts al final del body para mejor performance -->
    <!-- Bootstrap Bundle con Popper (Solo una vez) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Feather Icons (ejecutar después de cargar) -->
    <script>
        // Inicializar Feather Icons cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
            
            // Auto-ocultar alertas después de 5 segundos
            setTimeout(function() {
                var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
                alerts.forEach(function(alert) {
                    var bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
    </script>
    
    <!-- Scripts personalizados -->
    @if(file_exists(public_path('js/dashboard.js')))
        <script src="{{ asset('js/dashboard.js') }}"></script>
    @endif
    
    @stack('scripts')
    <!-- Service worker: cachea el armazón y las pantallas visitadas. -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
</body>
</html>