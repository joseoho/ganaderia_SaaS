<?php

namespace App\Http\Requests;

use App\Traits\TieneValidacionesInquilino;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreAnimalRequest extends FormRequest
{
    use TieneValidacionesInquilino;

    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'codigo_interno' => [
                'required',
                'string',
                'max:100',
                $this->uniqueInquilino('animales', 'codigo_interno'),
            ],
            // 'inquilino_id'   => 'required|exists:inquilinos,id',
            'especie' => ['required', Rule::in(array_keys(\App\Support\CatalogoAnimal::ESPECIES))],
            'categoria' => ['required', Rule::in(array_keys(\App\Support\CatalogoAnimal::CATEGORIAS))],
            'proposito' => ['nullable', Rule::in(array_keys(\App\Support\CatalogoAnimal::PROPOSITOS))],
            'lote_id' => ['nullable', Rule::exists('lotes', 'id')->where('inquilino_id', (int) Auth::user()?->inquilino_id)],
            'hierro' => ['nullable', 'string', 'max:60'],
            'numero_arete' => ['nullable', 'string', 'max:60'],
            'fecha_compra' => ['nullable', 'date'],
            'fecha_salida' => ['nullable', 'date', 'after_or_equal:fecha_compra'],
            'raza' => 'required|string|max:50',
            'fecha_nacimiento' => 'required|date',
            'sexo' => 'required|string|max:1',
            'peso_entrada' => 'nullable|numeric|min:0',
            'estado' => 'required|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_interno.unique' => 'Este código interno ya está registrado en su finca.',
            'codigo_interno.required' => 'El código interno es obligatorio.',
            'categoria.required' => 'La categoría es obligatoria.',
            'raza.required' => 'La raza es obligatoria.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'sexo.required' => 'El sexo es obligatorio.',
            'estado.required' => 'El estado es obligatorio.',
        ];
    }
}
