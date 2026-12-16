<?php

namespace App\Http\Requests\Transactions;

use App\Models\Location;
use App\Models\StockOpname;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateStockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stock_opnames.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*.physical_qty' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.reason' => ['nullable', 'string', 'max:500'],
            'add_item_id' => ['nullable', 'integer', 'exists:items,id'],
            'add_location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var StockOpname|null $opname */
            $opname = $this->route('stockOpname');
            $addItemId = $this->input('add_item_id');
            $addLocationId = $this->input('add_location_id');

            if (($addItemId && ! $addLocationId) || (! $addItemId && $addLocationId)) {
                $validator->errors()->add('add_item_id', 'Pilih barang dan lokasi sekaligus untuk menambah baris opname.');
            }

            if ($opname && $addLocationId) {
                $validLocation = Location::query()
                    ->whereKey((int) $addLocationId)
                    ->where('warehouse_id', $opname->warehouse_id)
                    ->exists();

                if (! $validLocation) {
                    $validator->errors()->add('add_location_id', 'Lokasi tambahan harus berada di gudang sesi opname.');
                }
            }
        });
    }
}
