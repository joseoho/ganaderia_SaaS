<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Entrar') · Control Ganadero</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="bg-light">

{{-- La misma marca y el mismo verde del panel: entrar no debe parecer otra app. --}}
<div class="d-flex flex-column min-vh-100">
    <header class="py-3">
        <div class="container d-flex align-items-center gap-2">
            <img src="{{ asset('assets/images/bobinonet.png') }}" alt="" height="34">
            <div>
                <div class="fw-bold">Control Ganadero</div>
                <div class="small text-muted">Animales, producción y dinero de la finca</div>
            </div>
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-start">
        <div class="container pb-5">
            @yield('content')
        </div>
    </main>

    <footer class="py-3 text-center small text-muted">
        <a href="https://github.com/joseoho/ganaderia_SaaS" class="text-muted text-decoration-none" rel="noopener">
            Control Ganadero SaaS
        </a>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
