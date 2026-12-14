@extends('layouts.layout')
@section('title', 'Resumen del día')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
    <x-page-header titulo="Resumen del día" />
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Ir al panel</a>
</div>
<p class="text-muted">
    Lo esencial de la finca en un texto. Se comparte por WhatsApp o se copia para el grupo del personal.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm p-3" style="max-width: 42rem">
    <pre id="resumen-texto" class="mb-3" style="white-space: pre-wrap; font-family: inherit; font-size: 1rem;">{{ $texto }}</pre>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-success">
            <i class="fab fa-whatsapp"></i> Compartir por WhatsApp
        </a>
        <button type="button" class="btn btn-outline-secondary" id="boton-copiar">
            <i class="fas fa-copy"></i> Copiar texto
        </button>
    </div>

    <p class="small text-muted mt-3 mb-0">
        El enlace abre WhatsApp con el texto listo; eliges a quién enviarlo. No se manda solo.
    </p>
</div>

@endsection

@push('scripts')
<script>
    document.getElementById('boton-copiar')?.addEventListener('click', function () {
        navigator.clipboard.writeText(document.getElementById('resumen-texto').innerText).then(() => {
            this.textContent = 'Copiado';
        });
    });
</script>
@endpush
