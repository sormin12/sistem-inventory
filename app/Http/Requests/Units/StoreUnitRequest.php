<?php

namespace App\Http\Requests\Units;

use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('units.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'abbreviation' => ['required', 'string', 'max:30', 'unique:'.Unit::class.',abbreviation'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama satuan wajib diisi.',
            'abbreviation.required' => 'Singkatan satuan wajib diisi.',
            'abbreviation.unique' => 'Singkatan satuan ini sudah terdaftar.',
        ];
    }
}
