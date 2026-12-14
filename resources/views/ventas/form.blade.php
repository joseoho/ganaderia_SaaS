{{-- Campos de venta, compartidos por registrar y editar. --}}
@php($venta = $venta ?? null)

<div class="row g-3">
    <div class="col-md-4">
        <label for="fecha" class="form-label">Fecha <span class="obligatorio">*</span></label>
        <input type="date" name="fecha" id="fecha" required
               class="form-control @error('fecha') is-invalid @enderror"
               max="{{ now()->toDateString() }}"
               value="{{ old('fecha', \App\Support\Formato::fecha($venta->fecha ?? null) ?: now()->toDateString()) }}">
        @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="cliente" class="form-label">Cliente <span class="obligatorio">*</span></label>
        <input type="text" name="cliente" id="cliente" required
               class="form-control @error('cliente') is-invalid @enderror"
               value="{{ old('cliente', $venta->cliente ?? '') }}">
        @error('cliente') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="descripcion" class="form-label">Descripción <span class="obligatorio">*</span></label>
        <textarea name="descripcion" id="descripcion" rows="2" required
                  class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $venta->descripcion ?? '') }}</textarea>
        @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="cantidad" class="form-label">Cantidad</label>
        <input type="number" step="0.01" min="0" name="cantidad" id="cantidad"
               class="form-control @error('cantidad') is-invalid @enderror"
               placeholder="Litros o kilos" value="{{ old('cantidad', $venta->cantidad ?? '') }}">
        @error('cantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="unidad" class="form-label">Unidad</label>
        <select name="unidad" id="unidad" class="form-select">
            <option value="">—</option>
            @foreach(['litros' => 'Litros', 'kg' => 'Kilos', 'animales' => 'Animales', 'unidades' => 'Unidades'] as $valor => $etiqueta)
                <option value="{{ $valor }}" @if(old('unidad', $venta->unidad ?? '') === $valor) selected @endif>{{ $etiqueta }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4">
        <label for="precio_unitario" class="form-label">Precio por unidad</label>
        <input type="number" step="0.01" min="0" name="precio_unitario" id="precio_unitario"
               class="form-control @error('precio_unitario') is-invalid @enderror"
               value="{{ old('precio_unitario', $venta->precio_unitario ?? '') }}">
        <div class="form-text">Para vender leche o carne con precio por litro o kilo.</div>
        @error('precio_unitario') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="monto_total" class="form-label">Monto total <span class="obligatorio">*</span></label>
        <input type="number" step="0.01" min="0" name="monto_total" id="monto_total" required
               class="form-control @error('monto_total') is-invalid @enderror"
               value="{{ old('monto_total', $venta->monto_total ?? '') }}">
        @error('monto_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @include('parciales.moneda', ['moneda' => $venta->moneda ?? 'USD'])
</div>
