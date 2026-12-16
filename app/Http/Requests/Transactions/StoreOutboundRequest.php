<?php

namespace App\Http\Requests\Transactions;

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Services\InventoryStockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOutboundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('outbound.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'destination' => ['required', 'string', 'max:200'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'items.*.requested_qty' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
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

            $allowNegative = app(InventoryStockService::class)->allowNegativeStock();
            $requestedByItem = [];
            $requestedByLocation = [];

            foreach ($items as $index => $line) {
                $itemId = (int) ($line['item_id'] ?? 0);
                $locId = ! empty($line['location_id']) ? (int) $line['location_id'] : null;
                $qty = (float) ($line['requested_qty'] ?? 0);

                if ($locId !== null && ! in_array($locId, $validLocationIds, true)) {
                    $validator->errors()->add(
                        "items.{$index}.location_id",
                        'Lokasi pada baris #'.($index + 1).' tidak berada di gudang yang dipilih.'
                    );

                    continue;
                }

                if ($itemId > 0 && $qty > 0) {
                    $requestedByItem[$itemId] = ($requestedByItem[$itemId] ?? 0.0) + $qty;
                    if ($locId !== null) {
                        $locKey = $itemId.':'.$locId;
                        $requestedByLocation[$locKey] = ($requestedByLocation[$locKey] ?? 0.0) + $qty;
                    }
                }
            }

            if ($allowNegative) {
                return;
            }

            foreach ($requestedByLocation as $locKey => $totalReq) {
                [$itemId, $locId] = array_map('intval', explode(':', $locKey));
                $available = (float) (ItemStock::query()
                    ->where('item_id', $itemId)
                    ->where('location_id', $locId)
                    ->value('quantity') ?? 0);

                if ($totalReq > $available) {
                    $item = Item::query()->find($itemId);
                    $loc = Location::query()->find($locId);
                    $validator->errors()->add(
                        'items',
                        sprintf(
                            'Permintaan %s di lokasi %s (%s) melebihi stok tersedia (%s).',
                            $item?->name ?? ('Barang #'.$itemId),
                            $loc?->code ?? ('Lokasi #'.$locId),
                            number_format($totalReq, 2, ',', '.'),
                            number_format($available, 2, ',', '.')
                        )
                    );
                }
            }

            foreach ($requestedByItem as $itemId => $totalReq) {
                $availableWarehouse = (float) ItemStock::query()
                    ->where('item_id', $itemId)
                    ->where('warehouse_id', $warehouseId)
                    ->sum('quantity');

                if ($totalReq > $availableWarehouse) {
                    $item = Item::query()->find($itemId);
                    $validator->errors()->add(
                        'items',
                        sprintf(
                            'Total permintaan %s (%s) melebihi total stok tersedia di gudang (%s).',
                            $item?->name ?? ('Barang #'.$itemId),
                            number_format($totalReq, 2, ',', '.'),
                            number_format($availableWarehouse, 2, ',', '.')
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
            'date.required' => 'Tanggal permintaan wajib diisi.',
            'destination.required' => 'Tujuan atau penerima barang wajib diisi.',
            'warehouse_id.required' => 'Gudang asal wajib dipilih.',
            'items.required' => 'Minimal satu baris barang wajib ditambahkan.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.requested_qty.required' => 'Jumlah permintaan wajib diisi.',
            'items.*.requested_qty.gt' => 'Jumlah permintaan harus lebih besar dari 0.',
        ];
    }
}
