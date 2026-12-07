<?php

namespace App\Http\Requests\Area;

use App\Models\Area;
use Illuminate\Foundation\Http\FormRequest;

class StoreAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Area::class);
    }

    public function rules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:30', 'unique:areas,codigo'],
            'nombre' => ['required', 'string', 'max:100', 'unique:areas,nombre'],
            'descripcion' => ['nullable', 'string'],
            'responsable_id' => ['nullable', 'integer', 'exists:empleados,id'],
            'presupuesto' => ['nullable', 'numeric', 'min:0'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
