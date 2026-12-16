<?php

namespace App\Http\Requests\Transactions;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stock_opnames.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'opname_date' => ['required', 'date'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $warehouseId = (int) $this->input('warehouse_id');
            $locationId = ! empty($this->input('location_id')) ? (int) $this->input('location_id') : null;

            if ($warehouseId > 0 && $locationId !== null) {
                $exists = Location::query()
                    ->whereKey($locationId)
                    ->where('warehouse_id', $warehouseId)
                    ->exists();

                if (! $exists) {
                    $validator->errors()->add('location_id', 'Lokasi yang dipilih tidak berada pada gudang tersebut.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'opname_date.required' => 'Tanggal stock opname wajib diisi.',
            'warehouse_id.required' => 'Gudang wajib dipilih.',
        ];
    }
}
