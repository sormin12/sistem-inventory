<?php

namespace App\Http\Requests\Transactions;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInboundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inbound.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'action' => ['nullable', 'in:draft,final'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.location_id' => ['required', 'integer', 'exists:locations,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $warehouseId = (int) $this->input('warehouse_id');
            $items = $this->input('items', []);

            if ($warehouseId <= 0 || ! is_array($items)) {
                return;
            }

            $validLocationIds = Location::query()
                ->where('warehouse_id', $warehouseId)
                ->pluck('id')
                ->all();

            foreach ($items as $index => $line) {
                $locId = (int) ($line['location_id'] ?? 0);
                if ($locId > 0 && ! in_array($locId, $validLocationIds, true)) {
                    $validator->errors()->add(
                        "items.{$index}.location_id",
                        'Lokasi penyimpanan pada baris #'.($index + 1).' tidak berada di gudang tujuan yang dipilih.'
                    );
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
            'date.required' => 'Tanggal transaksi wajib diisi.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'warehouse_id.required' => 'Gudang tujuan wajib dipilih.',
            'items.required' => 'Minimal satu baris barang wajib ditambahkan.',
            'items.min' => 'Minimal satu baris barang wajib ditambahkan.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.location_id.required' => 'Lokasi rak/bin penyimpanan wajib dipilih.',
            'items.*.quantity.required' => 'Jumlah barang masuk wajib diisi.',
            'items.*.quantity.gt' => 'Jumlah barang masuk harus lebih besar dari 0.',
        ];
    }
}
