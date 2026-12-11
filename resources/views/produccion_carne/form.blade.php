{{-- Campos del pesaje. El formulario lo pone la vista (create/edit) para no
     anidar etiquetas <form>. --}}
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-bold">Animal</label>
        <select name="animal_id" class="form-select @error('animal_id') is-invalid @enderror" required>
            <option value="">Seleccione…</option>
            @foreach($animales as $a)
                <option value="{{ $a->id }}"
                    @if((string) old('animal_id', $produccion->animal_id ?? '') === (string) $a->id) selected @endif>
                    {{ $a->codigo_interno }}
                </option>
            @endforeach
        </select>
        @error('animal_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-bold">Fecha</label>
        <input type="date" name="fecha" class="form-control @error('fecha') is-invalid @enderror"
               max="{{ now()->toDateString() }}"
               value="{{ old('fecha', \App\Support\Formato::fecha($produccion->fecha ?? null)) }}" required>
        @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-bold">Peso (kg)</label>
        <input type="number" step="0.01" min="1" name="peso"
               class="form-control @error('peso') is-invalid @enderror"
               value="{{ old('peso', $produccion->peso ?? '') }}" required>
        @error('peso') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-2">
        <label class="form-label">Tipo de pesaje</label>
        <select name="tipo_pesaje" class="form-select @error('tipo_pesaje') is-invalid @enderror">
            @foreach($tipos as $valor => $etiqueta)
                <option value="{{ $valor }}"
                    @if(old('tipo_pesaje', $produccion->tipo_pesaje ?? 'mensual') === $valor) selected @endif>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
        @error('tipo_pesaje') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label">Observaciones</label>
        <textarea name="observaciones" class="form-control" rows="2" maxlength="500">{{ old('observaciones', $produccion->observaciones ?? '') }}</textarea>
    </div>
</div>

<p class="text-muted small mt-2 mb-0">
    La <strong>ganancia diaria</strong> y el peso anterior los calcula el sistema al guardar, comparando
    con el pesaje anterior del animal. Si cargas pesajes atrasados, se recalculan todos.
</p>
