<div class="mb-3">
        <label for="cliente" class="form-label">Cliente</label>
        <input type="text" name="cliente" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="descripcion" class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control" required></textarea>
    </div>
    <div class="mb-3">
        <label for="fecha" class="form-label">Fecha</label>
        <input type="date" name="fecha" class="form-control" required>
    </div>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label for="cantidad" class="form-label">Cantidad</label>
            <input type="number" step="0.01" min="0" name="cantidad" class="form-control"
                   placeholder="Litros o kilos">
        </div>
        <div class="col-md-4 mb-3">
            <label for="unidad" class="form-label">Unidad</label>
            <select name="unidad" class="form-select">
                <option value="">—</option>
                <option value="litros">Litros</option>
                <option value="kg">Kilos</option>
                <option value="animales">Animales</option>
                <option value="unidades">Unidades</option>
            </select>
        </div>
        <div class="col-md-4 mb-3">
            <label for="precio_unitario" class="form-label">Precio por unidad</label>
            <input type="number" step="0.01" min="0" name="precio_unitario" class="form-control">
            <small class="text-muted">Para vender leche o carne con precio por litro o kilo.</small>
        </div>
    </div>

    <div class="mb-3">
        <label for="monto_total" class="form-label">Monto Total</label>
        <input type="number" step="0.01" name="monto_total" class="form-control" required>

    @include('parciales.moneda')

    </div>
