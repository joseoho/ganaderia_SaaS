<?php

namespace App\Http\Requests;

use App\Support\CatalogoAnimal;
use App\Traits\TieneValidacionesInquilino;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreProduccionCarneRequest extends FormRequest
{
    use TieneValidacionesInquilino;

    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'animal_id' => ['required', $this->existsInquilino('animales')],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'tipo_pesaje' => ['nullable', Rule::in(array_keys(CatalogoAnimal::TIPOS_PESAJE))],
            'peso' => ['required', 'numeric', 'min:1', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:500'],

        ];
    }

    public function messages(): array
    {
        return [
            'animal_id.exists' => 'El animal seleccionado no existe o no pertenece a su finca.',
            'fecha.before_or_equal' => 'No se puede pesar un animal con fecha futura.',
            'tipo_pesaje.in' => 'El tipo de pesaje no es válido.',
            'peso.required' => 'Debe ingresar el peso del animal.',
            'peso.min' => 'El peso debe ser mayor que cero.',
            'peso.max' => 'Ese peso no es creíble para un animal: revisa la unidad (kilos).',
        ];
    }
}
