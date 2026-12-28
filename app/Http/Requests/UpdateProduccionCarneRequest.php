<?php

namespace App\Http\Requests;

use App\Support\CatalogoAnimal;
use App\Traits\TieneValidacionesInquilino;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateProduccionCarneRequest extends FormRequest
{
    use TieneValidacionesInquilino;

    public function authorize(): bool
    {
        if (! Auth::check()) {
            return false;
        }
        $produccion = $this->route('produccion');

        return $produccion && $produccion->inquilino_id === Auth::user()->inquilino_id;
    }

    public function rules(): array
    {
        return [
            'animal_id' => ['required', $this->existsInquilino('animales')],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'tipo_pesaje' => ['nullable', Rule::in(array_keys(CatalogoAnimal::TIPOS_PESAJE))],
            'peso' => ['required', 'numeric', 'min:1', 'max:2000'],
            'observaciones' => 'nullable|string|max:500',
        ];
    }
}
