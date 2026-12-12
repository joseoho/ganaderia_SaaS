@php($monedaActual = old('moneda', $moneda ?? 'USD'))
<div class="col-md-4">
    <label class="form-label">Moneda</label>
    <select name="moneda" class="form-select">
        @foreach(\App\Support\Moneda::MONEDAS as $clave => $etiqueta)
            <option value="{{ $clave }}" @if($monedaActual === $clave) selected @endif>{{ $etiqueta }}</option>
        @endforeach
    </select>
    <small class="text-muted">En bolívares o pesos se valoriza con la tasa de la fecha.</small>
</div>
