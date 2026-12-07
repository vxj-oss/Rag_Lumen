<?php

namespace App\Http\Requests\Area;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('area'));
    }

    public function rules(): array
    {
        $areaId = $this->route('area')->id;

        return [
            'codigo' => ['nullable', 'string', 'max:30', Rule::unique('areas', 'codigo')->ignore($areaId)],
            'nombre' => ['required', 'string', 'max:100', Rule::unique('areas', 'nombre')->ignore($areaId)],
            'descripcion' => ['nullable', 'string'],
            'responsable_id' => ['nullable', 'integer', 'exists:empleados,id'],
            'presupuesto' => ['nullable', 'numeric', 'min:0'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
