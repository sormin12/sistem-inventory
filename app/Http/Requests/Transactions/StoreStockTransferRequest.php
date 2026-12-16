<?php

namespace App\Http\Requests\Transactions;

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Services\InventoryStockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stocks.transfer') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.from_location_id' => ['required', 'integer', 'exists:locations,id'],
            'items.*.to_location_id' => ['required', 'integer', 'exists:locations,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $fromWh = (int) $this->input('from_warehouse_id');
            $toWh = (int) $this->input('to_warehouse_id');
            $items = $this->input('items', []);

            if ($fromWh <= 0 || $toWh <= 0 || ! is_array($items)) {
                return;
            }

            $fromLocIds = Location::query()->where('warehouse_id', $fromWh)->pluck('id')->all();
            $toLocIds = Location::query()->where('warehouse_id', $toWh)->pluck('id')->all();

            $allowNegative = app(InventoryStockService::class)->allowNegativeStock();
            $requestedBySource = [];

            foreach ($items as $index => $line) {
                $fromLoc = (int) ($line['from_location_id'] ?? 0);
                $toLoc = (int) ($line['to_location_id'] ?? 0);
                $itemId = (int) ($line['item_id'] ?? 0);
                $qty = (float) ($line['quantity'] ?? 0);

                if ($fromLoc > 0 && ! in_array($fromLoc, $fromLocIds, true)) {
                    $validator->errors()->add(
                        "items.{$index}.from_location_id",
                        'Lokasi asal pada baris #'.($index + 1).' tidak berada di gudang asal.'
                    );
                }

                if ($toLoc > 0 && ! in_array($toLoc, $toLocIds, true)) {
                    $validator->errors()->add(
                        "items.{$index}.to_location_id",
                        'Lokasi tujuan pada baris #'.($index + 1).' tidak berada di gudang tujuan.'
                    );
                }

                if ($fromLoc > 0 && $fromLoc === $toLoc) {
                    $validator->errors()->add(
                        "items.{$index}.to_location_id",
                        'Lokasi tujuan pada baris #'.($index + 1).' tidak boleh sama dengan lokasi asal.'
                    );
                }

                if ($itemId > 0 && $fromLoc > 0 && $qty > 0) {
                    $key = $itemId.':'.$fromLoc;
                    $requestedBySource[$key] = ($requestedBySource[$key] ?? 0.0) + $qty;
                }
            }

            if ($allowNegative) {
                return;
            }

            foreach ($requestedBySource as $key => $totalQty) {
                [$itemId, $locId] = array_map('intval', explode(':', $key));
                $available = (float) (ItemStock::query()
                    ->where('item_id', $itemId)
                    ->where('location_id', $locId)
                    ->value('quantity') ?? 0);

                if ($totalQty > $available) {
                    $item = Item::query()->find($itemId);
                    $loc = Location::query()->find($locId);
                    $validator->errors()->add(
                        'items',
                        sprintf(
                            'Stok %s di lokasi asal %s tidak mencukupi untuk transfer (tersedia: %s, diminta: %s).',
                            $item?->name ?? ('Barang #'.$itemId),
                            $loc?->code ?? ('Lokasi #'.$locId),
                            number_format($available, 2, ',', '.'),
                            number_format($totalQty, 2, ',', '.')
                        )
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
            'date.required' => 'Tanggal transfer wajib diisi.',
            'from_warehouse_id.required' => 'Gudang asal wajib dipilih.',
            'to_warehouse_id.required' => 'Gudang tujuan wajib dipilih.',
            'items.required' => 'Minimal satu baris barang wajib ditambahkan.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.from_location_id.required' => 'Lokasi asal wajib dipilih.',
            'items.*.to_location_id.required' => 'Lokasi tujuan wajib dipilih.',
            'items.*.quantity.required' => 'Jumlah transfer wajib diisi.',
            'items.*.quantity.gt' => 'Jumlah transfer harus lebih besar dari 0.',
        ];
    }
}
