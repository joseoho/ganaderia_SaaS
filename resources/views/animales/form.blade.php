@php
    use App\Support\CatalogoAnimal;
    $especies = CatalogoAnimal::ESPECIES;
    $categorias = CatalogoAnimal::CATEGORIAS;
    $propositos = CatalogoAnimal::PROPOSITOS;
    $estados = CatalogoAnimal::ESTADOS;
    $lotesDisponibles = $lotes ?? collect();
@endphp

<div class="row g-3">
    <div class="col-md-4">
        <label for="codigo_interno" class="form-label font-weight-bold">Código interno <span class="text-danger">*</span></label>
        <input type="text" name="codigo_interno" id="codigo_interno"
               class="form-control @error('codigo_interno') is-invalid @enderror"
               value="{{ old('codigo_interno', $animal->codigo_interno ?? '') }}" required>
        @error('codigo_interno') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <small class="text-muted">La clave del animal en la finca. Se busca por este código y es el del QR.</small>
    </div>

    <div class="col-md-4">
        <label for="especie" class="form-label fw-bold">Especie <span class="text-danger">*</span></label>
        <select name="especie" id="especie" class="form-select @error('especie') is-invalid @enderror" required>
            @foreach($especies as $valor => $etiqueta)
                <option value="{{ $valor }}"
                    @if(old('especie', $animal->especie ?? 'bovino') === $valor) selected @endif>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
        @error('especie') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="categoria" class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
        <select name="categoria" id="categoria" class="form-select @error('categoria') is-invalid @enderror" required>
            @foreach($categorias as $valor => $etiqueta)
                <option value="{{ $valor }}"
                    @if(old('categoria', $animal->categoria ?? 'otro') === $valor) selected @endif>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
        @error('categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="proposito" class="form-label">Propósito</label>
        <select name="proposito" id="proposito" class="form-select @error('proposito') is-invalid @enderror">
            <option value="">Sin definir</option>
            @foreach($propositos as $valor => $etiqueta)
                <option value="{{ $valor }}"
                    @if(old('proposito', $animal->proposito ?? '') === $valor) selected @endif>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4">
        <label for="raza" class="form-label fw-bold">Raza <span class="text-danger">*</span></label>
        <input type="text" name="raza" id="raza" class="form-control @error('raza') is-invalid @enderror"
               list="razas" value="{{ old('raza', $animal->raza ?? '') }}" required>
        <datalist id="razas">
            @foreach(['Brahman', 'Holstein', 'Angus', 'Simmental', 'F1', 'Hereford', 'Charolais', 'Limousin', 'Gyr', 'Nelore', 'Cebú', 'Guernsey', 'Carora', 'Otras'] as $raza)
                <option value="{{ $raza }}"></option>
            @endforeach
        </datalist>
        @error('raza') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="lote_id" class="form-label">Lote</label>
        <select name="lote_id" id="lote_id" class="form-select @error('lote_id') is-invalid @enderror">
            <option value="">Sin lote</option>
            @foreach($lotesDisponibles as $lote)
                <option value="{{ $lote->id }}"
                    @if((string) old('lote_id', $animal->lote_id ?? '') === (string) $lote->id) selected @endif>
                    {{ $lote->nombre }}
                </option>
            @endforeach
        </select>
        <small class="text-muted">Ordeño, escotero, vaquera, levante…</small>
    </div>

    <div class="col-md-4">
        <label for="hierro" class="form-label">Hierro / marca</label>
        <input type="text" name="hierro" id="hierro" class="form-control" maxlength="60"
               value="{{ old('hierro', $animal->hierro ?? '') }}">
    </div>

    <div class="col-md-4">
        <label for="numero_arete" class="form-label">Número de arete</label>
        <input type="text" name="numero_arete" id="numero_arete" class="form-control" maxlength="60"
               value="{{ old('numero_arete', $animal->numero_arete ?? '') }}">
        <small class="text-muted">El número visible del arete; el QR va pegado en él.</small>
    </div>

    <div class="col-md-4">
        <label for="fecha_nacimiento" class="form-label fw-bold">Fecha de nacimiento <span class="text-danger">*</span></label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento"
               class="form-control @error('fecha_nacimiento') is-invalid @enderror"
               value="{{ old('fecha_nacimiento', \App\Support\Formato::fecha($animal->fecha_nacimiento ?? null)) }}" required>
        @error('fecha_nacimiento') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="sexo" class="form-label fw-bold">Sexo <span class="text-danger">*</span></label>
        <select name="sexo" id="sexo" class="form-select @error('sexo') is-invalid @enderror" required>
            <option value="">Seleccione…</option>
            <option value="M" @if(old('sexo', $animal->sexo ?? '') === 'M') selected @endif>Macho</option>
            <option value="H" @if(old('sexo', $animal->sexo ?? '') === 'H') selected @endif>Hembra</option>
        </select>
    </div>

    <div class="col-md-4">
        <label for="peso_entrada" class="form-label">Peso actual (kg)</label>
        <input type="number" step="0.01" min="0" name="peso_entrada" id="peso_entrada" class="form-control"
               value="{{ old('peso_entrada', $animal->peso_entrada ?? '') }}">
    </div>

    <div class="col-md-4">
        <label for="fecha_compra" class="form-label">Fecha de compra</label>
        <input type="date" name="fecha_compra" id="fecha_compra" class="form-control"
               value="{{ old('fecha_compra', \App\Support\Formato::fecha($animal->fecha_compra ?? null)) }}">
    </div>

    <div class="col-md-4">
        <label for="fecha_salida" class="form-label">Fecha de salida</label>
        <input type="date" name="fecha_salida" id="fecha_salida" class="form-control"
               value="{{ old('fecha_salida', \App\Support\Formato::fecha($animal->fecha_salida ?? null)) }}">
        <small class="text-muted">Cuando se vende o sale de la finca.</small>
    </div>

    <div class="col-md-4">
        <label for="estado" class="form-label fw-bold">Estado <span class="text-danger">*</span></label>
        <select name="estado" id="estado" class="form-select @error('estado') is-invalid @enderror" required>
            @foreach($estados as $valor => $etiqueta)
                <option value="{{ $valor }}"
                    @if(old('estado', $animal->estado ?? 'activo') === $valor) selected @endif>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
    </div>
</div>
