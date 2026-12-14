{{-- Campos de compra, compartidos por registrar y editar. --}}
@php($compra = $compra ?? null)

<div class="row g-3">
    <div class="col-md-4">
        <label for="fecha" class="form-label">Fecha <span class="obligatorio">*</span></label>
        <input type="date" name="fecha" id="fecha" required
               class="form-control @error('fecha') is-invalid @enderror"
               max="{{ now()->toDateString() }}"
               value="{{ old('fecha', \App\Support\Formato::fecha($compra->fecha ?? null) ?: now()->toDateString()) }}">
        @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="proveedor" class="form-label">Proveedor <span class="obligatorio">*</span></label>
        <input type="text" name="proveedor" id="proveedor" required
               class="form-control @error('proveedor') is-invalid @enderror"
               value="{{ old('proveedor', $compra->proveedor ?? '') }}">
        @error('proveedor') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="descripcion" class="form-label">Descripción <span class="obligatorio">*</span></label>
        <textarea name="descripcion" id="descripcion" rows="2" required
                  class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $compra->descripcion ?? '') }}</textarea>
        @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="monto_total" class="form-label">Monto <span class="obligatorio">*</span></label>
        <input type="number" step="0.01" min="0" name="monto_total" id="monto_total" required
               class="form-control @error('monto_total') is-invalid @enderror"
               value="{{ old('monto_total', old('monto', $compra->monto_total ?? '')) }}">
        @error('monto_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @error('monto') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @include('parciales.moneda', ['moneda' => $compra->moneda ?? 'USD'])
</div>
