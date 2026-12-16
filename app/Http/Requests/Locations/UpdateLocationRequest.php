<?php

namespace App\Http\Requests\Locations;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('locations.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Location|null $location */
        $location = $this->route('location');

        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique(Location::class, 'code')->ignore($location?->id),
            ],
            'rack_zone' => ['required', 'string', 'max:100'],
            'bin_position' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'Gudang wajib dipilih.',
            'warehouse_id.exists' => 'Gudang yang dipilih tidak valid.',
            'code.required' => 'Kode lokasi wajib diisi.',
            'code.alpha_dash' => 'Kode lokasi hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'code.unique' => 'Kode lokasi ini sudah digunakan.',
            'rack_zone.required' => 'Zona / rak wajib diisi.',
            'capacity.numeric' => 'Kapasitas harus berupa angka.',
            'capacity.min' => 'Kapasitas tidak boleh bernilai negatif.',
        ];
    }
}
