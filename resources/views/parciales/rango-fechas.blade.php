{{-- Rango de fechas de los reportes. Por defecto: el mes en curso. --}}
@php
    $desdeValor = old('desde', $desde ?? now()->startOfMonth()->toDateString());
    $hastaValor = old('hasta', $hasta ?? now()->toDateString());
@endphp

<form method="GET" action="{{ $accion }}" class="filtros-barra mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label" for="r-desde">Desde</label>
            <input id="r-desde" type="date" name="desde" class="form-control" value="{{ $desdeValor }}" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="r-hasta">Hasta</label>
            <input id="r-hasta" type="date" name="hasta" class="form-control" value="{{ $hastaValor }}" required>
        </div>
        <div class="col-12 col-md-4">
            <div class="btn-group" role="group" aria-label="Rangos rápidos">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-rango="mes">Este mes</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-rango="anterior">Mes pasado</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-rango="30">Últimos 30 días</button>
            </div>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button class="btn btn-primary">Generar</button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    // Botones de rango: ponen las fechas sin recargar; luego se pulsa Generar.
    (function () {
        function iso(d) {
            var m = ('0' + (d.getMonth() + 1)).slice(-2);
            var dd = ('0' + d.getDate()).slice(-2);
            return d.getFullYear() + '-' + m + '-' + dd;
        }

        document.querySelectorAll('[data-rango]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var hoy = new Date();
                var inicio;
                var fin = hoy;
                var rango = this.getAttribute('data-rango');

                if (rango === 'mes') {
                    inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
                } else if (rango === 'anterior') {
                    inicio = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
                    fin = new Date(hoy.getFullYear(), hoy.getMonth(), 0);
                } else {
                    inicio = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - 29);
                }

                document.getElementById('r-desde').value = iso(inicio);
                document.getElementById('r-hasta').value = iso(fin);
            });
        });
    })();
</script>
@endpush
