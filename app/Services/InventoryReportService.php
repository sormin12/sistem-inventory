<?php

namespace App\Services;

use App\Models\InboundItem;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\OutboundItem;
use App\Models\StockLedger;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InventoryReportService
{
    public const TAB_STOCK_SUMMARY = 'stock_summary';

    public const TAB_MUTATIONS = 'mutations';

    public const TAB_INBOUND = 'inbound';

    public const TAB_OUTBOUND = 'outbound';

    public const TAB_LOW_STOCK = 'low_stock';

    /**
     * @return array<string, string>
     */
    public function availableTabs(): array
    {
        return [
            self::TAB_STOCK_SUMMARY => 'Stok Akhir & Nilai Aset',
            self::TAB_MUTATIONS => 'Mutasi Stok (Kartu Stok)',
            self::TAB_INBOUND => 'Barang Masuk',
            self::TAB_OUTBOUND => 'Barang Keluar',
            self::TAB_LOW_STOCK => 'Stok Menipis / Habis',
        ];
    }

    /**
     * Normalize incoming filter parameters from HTTP request.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function normalizeFilters(array $input): array
    {
        $tab = trim((string) ($input['tab'] ?? self::TAB_STOCK_SUMMARY));
        if (! array_key_exists($tab, $this->availableTabs())) {
            $tab = self::TAB_STOCK_SUMMARY;
        }

        $today = CarbonImmutable::now('Asia/Jakarta');
        $defaultFrom = $today->startOfMonth()->toDateString();
        $defaultTo = $today->toDateString();

        $dateFrom = trim((string) ($input['date_from'] ?? ''));
        $dateTo = trim((string) ($input['date_to'] ?? ''));

        if ($dateFrom === '' && $dateTo === '') {
            $dateFrom = $defaultFrom;
            $dateTo = $defaultTo;
        }

        return [
            'tab' => $tab,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'warehouse_id' => trim((string) ($input['warehouse_id'] ?? '')),
            'category_id' => trim((string) ($input['category_id'] ?? '')),
            'supplier_id' => trim((string) ($input['supplier_id'] ?? '')),
            'item_id' => trim((string) ($input['item_id'] ?? '')),
            'movement_type' => trim((string) ($input['movement_type'] ?? '')),
            'status' => trim((string) ($input['status'] ?? '')),
        ];
    }

    /**
     * Build structured report data (rows/paginator, summary metrics, export headings & flat export rows).
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    public function buildReport(array $filters, bool $paginate = true, int $perPage = 20): array
    {
        return match ($filters['tab']) {
            self::TAB_MUTATIONS => $this->buildMutationsReport($filters, $paginate, $perPage),
            self::TAB_INBOUND => $this->buildInboundReport($filters, $paginate, $perPage),
            self::TAB_OUTBOUND => $this->buildOutboundReport($filters, $paginate, $perPage),
            self::TAB_LOW_STOCK => $this->buildLowStockReport($filters, $paginate, $perPage),
            default => $this->buildStockSummaryReport($filters, $paginate, $perPage),
        };
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildStockSummaryReport(array $filters, bool $paginate, int $perPage): array
    {
        $query = ItemStock::query()
            ->with(['item.category', 'item.unit', 'warehouse', 'location'])
            ->whereHas('item', function ($q) use ($filters): void {
                $q->where('is_active', true);
                if ($filters['category_id'] !== '') {
                    $q->where('category_id', (int) $filters['category_id']);
                }
            });

        if ($filters['warehouse_id'] !== '') {
            $query->where('warehouse_id', (int) $filters['warehouse_id']);
        }

        if ($filters['item_id'] !== '') {
            $query->where('item_id', (int) $filters['item_id']);
        }

        $allMatching = (clone $query)
            ->orderBy('warehouse_id')
            ->orderBy('item_id')
            ->get();

        $totalQty = 0.0;
        $totalAssetValue = 0.0;
        foreach ($allMatching as $stock) {
            $qty = (float) $stock->quantity;
            $price = (float) ($stock->item?->purchase_price ?? 0);
            $totalQty += $qty;
            $totalAssetValue += ($qty * $price);
        }

        $rows = $paginate
            ? (clone $query)->orderBy('warehouse_id')->orderBy('item_id')->paginate($perPage)->withQueryString()
            : $allMatching;

        $headings = [
            'SKU',
            'Nama Barang',
            'Kategori',
            'Gudang',
            'Lokasi Rak',
            'Stok Tersedia',
            'Satuan',
            'Stok Minimum',
            'Harga Beli Satuan (Rp)',
            'Total Nilai Aset (Rp)',
        ];

        $exportRows = $allMatching->map(function (ItemStock $row): array {
            $qty = round((float) $row->quantity, 2);
            $purchasePrice = round((float) ($row->item?->purchase_price ?? 0), 2);
            $assetValue = round($qty * $purchasePrice, 2);

            return [
                $row->item?->sku_code ?? '-',
                $row->item?->name ?? '-',
                $row->item?->category?->name ?? '-',
                $row->warehouse?->name ?? '-',
                $row->location?->code ?? '-',
                $qty,
                $row->item?->unit?->abbreviation ?? '-',
                round((float) ($row->item?->min_stock ?? 0), 2),
                $purchasePrice,
                $assetValue,
            ];
        })->all();

        return [
            'title' => 'Laporan Stok Akhir & Nilai Aset',
            'summary' => [
                'row_count' => $allMatching->count(),
                'total_qty' => round($totalQty, 2),
                'total_asset_value' => round($totalAssetValue, 2),
            ],
            'rows' => $rows,
            'headings' => $headings,
            'exportRows' => $exportRows,
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildMutationsReport(array $filters, bool $paginate, int $perPage): array
    {
        $query = StockLedger::query()
            ->with(['item.category', 'item.unit', 'warehouse', 'location', 'creator']);

        if ($filters['date_from'] !== '') {
            $from = CarbonImmutable::parse($filters['date_from'], 'Asia/Jakarta')->startOfDay()->utc();
            $query->where('created_at', '>=', $from);
        }

        if ($filters['date_to'] !== '') {
            $to = CarbonImmutable::parse($filters['date_to'], 'Asia/Jakarta')->endOfDay()->utc();
            $query->where('created_at', '<=', $to);
        }

        if ($filters['warehouse_id'] !== '') {
            $query->where('warehouse_id', (int) $filters['warehouse_id']);
        }

        if ($filters['item_id'] !== '') {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if ($filters['category_id'] !== '') {
            $query->whereHas('item', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }

        if ($filters['movement_type'] !== '') {
            $query->where('type', $filters['movement_type']);
        }

        $totalIn = round((float) (clone $query)->sum('qty_in'), 2);
        $totalOut = round((float) (clone $query)->sum('qty_out'), 2);
        $rowCount = (clone $query)->count();

        $rows = $paginate
            ? (clone $query)->latest('created_at')->latest('id')->paginate($perPage)->withQueryString()
            : (clone $query)->latest('created_at')->latest('id')->get();

        $allForExport = $paginate ? collect() : $rows;

        $headings = [
            'Waktu (WIB)',
            'No. Dokumen',
            'Jenis Mutasi',
            'SKU',
            'Nama Barang',
            'Gudang',
            'Lokasi Rak',
            'Masuk',
            'Keluar',
            'Saldo Akhir',
            'Satuan',
            'Petugas',
        ];

        $exportRows = $allForExport->map(fn (StockLedger $l): array => [
            $l->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
            $l->document_number,
            $l->type,
            $l->item?->sku_code ?? '-',
            $l->item?->name ?? '-',
            $l->warehouse?->name ?? '-',
            $l->location?->code ?? '-',
            round((float) $l->qty_in, 2),
            round((float) $l->qty_out, 2),
            round((float) $l->balance_after, 2),
            $l->item?->unit?->abbreviation ?? '-',
            $l->creator?->name ?? '-',
        ])->all();

        return [
            'title' => 'Laporan Mutasi Stok (Kartu Stok)',
            'summary' => [
                'row_count' => $rowCount,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
            ],
            'rows' => $rows,
            'headings' => $headings,
            'exportRows' => $exportRows,
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildInboundReport(array $filters, bool $paginate, int $perPage): array
    {
        $query = InboundItem::query()
            ->with(['inboundTransaction.supplier', 'inboundTransaction.warehouse', 'inboundTransaction.creator', 'item.category', 'item.unit', 'location'])
            ->whereHas('inboundTransaction', function ($q) use ($filters): void {
                if ($filters['date_from'] !== '') {
                    $q->whereDate('date', '>=', $filters['date_from']);
                }
                if ($filters['date_to'] !== '') {
                    $q->whereDate('date', '<=', $filters['date_to']);
                }
                if ($filters['warehouse_id'] !== '') {
                    $q->where('warehouse_id', (int) $filters['warehouse_id']);
                }
                if ($filters['supplier_id'] !== '') {
                    $q->where('supplier_id', (int) $filters['supplier_id']);
                }
                if ($filters['status'] !== '') {
                    $q->where('status', $filters['status']);
                }
            });

        if ($filters['item_id'] !== '') {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if ($filters['category_id'] !== '') {
            $query->whereHas('item', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }

        $allLines = (clone $query)->latest('id')->get();
        $totalQty = 0.0;
        $totalPurchaseValue = 0.0;
        foreach ($allLines as $line) {
            $qty = (float) $line->quantity;
            $price = (float) ($line->item?->purchase_price ?? 0);
            $totalQty += $qty;
            $totalPurchaseValue += ($qty * $price);
        }

        $rows = $paginate
            ? (clone $query)->latest('id')->paginate($perPage)->withQueryString()
            : $allLines;

        $headings = [
            'Tanggal',
            'No. Dokumen',
            'Status',
            'Supplier',
            'Gudang',
            'Lokasi Rak',
            'SKU',
            'Nama Barang',
            'Jumlah',
            'Satuan',
            'Estimasi Nilai Beli (Rp)',
        ];

        $exportRows = $allLines->map(function (InboundItem $line): array {
            $qty = round((float) $line->quantity, 2);
            $value = round($qty * (float) ($line->item?->purchase_price ?? 0), 2);

            return [
                $line->inboundTransaction?->date?->format('d/m/Y') ?? '-',
                $line->inboundTransaction?->document_number ?? '-',
                strtoupper((string) ($line->inboundTransaction?->status ?? '-')),
                $line->inboundTransaction?->supplier?->name ?? '-',
                $line->inboundTransaction?->warehouse?->name ?? '-',
                $line->location?->code ?? '-',
                $line->item?->sku_code ?? '-',
                $line->item?->name ?? '-',
                $qty,
                $line->item?->unit?->abbreviation ?? '-',
                $value,
            ];
        })->all();

        return [
            'title' => 'Laporan Barang Masuk',
            'summary' => [
                'row_count' => $allLines->count(),
                'total_qty' => round($totalQty, 2),
                'total_value' => round($totalPurchaseValue, 2),
            ],
            'rows' => $rows,
            'headings' => $headings,
            'exportRows' => $exportRows,
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildOutboundReport(array $filters, bool $paginate, int $perPage): array
    {
        $query = OutboundItem::query()
            ->with(['outboundTransaction.warehouse', 'outboundTransaction.requester', 'item.category', 'item.unit', 'location'])
            ->whereHas('outboundTransaction', function ($q) use ($filters): void {
                if ($filters['date_from'] !== '') {
                    $q->whereDate('date', '>=', $filters['date_from']);
                }
                if ($filters['date_to'] !== '') {
                    $q->whereDate('date', '<=', $filters['date_to']);
                }
                if ($filters['warehouse_id'] !== '') {
                    $q->where('warehouse_id', (int) $filters['warehouse_id']);
                }
                if ($filters['status'] !== '') {
                    $q->where('status', $filters['status']);
                }
            });

        if ($filters['item_id'] !== '') {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if ($filters['category_id'] !== '') {
            $query->whereHas('item', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }

        $allLines = (clone $query)->latest('id')->get();
        $totalRequested = round((float) $allLines->sum('requested_qty'), 2);
        $totalFulfilled = round((float) $allLines->sum('fulfilled_qty'), 2);

        $rows = $paginate
            ? (clone $query)->latest('id')->paginate($perPage)->withQueryString()
            : $allLines;

        $headings = [
            'Tanggal',
            'No. Dokumen',
            'Status',
            'Tujuan',
            'Gudang',
            'Lokasi Rak',
            'SKU',
            'Nama Barang',
            'Diminta',
            'Dikeluarkan',
            'Satuan',
        ];

        $exportRows = $allLines->map(fn (OutboundItem $line): array => [
            $line->outboundTransaction?->date?->format('d/m/Y') ?? '-',
            $line->outboundTransaction?->document_number ?? '-',
            strtoupper((string) ($line->outboundTransaction?->status ?? '-')),
            $line->outboundTransaction?->destination ?? '-',
            $line->outboundTransaction?->warehouse?->name ?? '-',
            $line->location?->code ?? '-',
            $line->item?->sku_code ?? '-',
            $line->item?->name ?? '-',
            round((float) $line->requested_qty, 2),
            round((float) $line->fulfilled_qty, 2),
            $line->item?->unit?->abbreviation ?? '-',
        ])->all();

        return [
            'title' => 'Laporan Barang Keluar',
            'summary' => [
                'row_count' => $allLines->count(),
                'total_requested' => $totalRequested,
                'total_fulfilled' => $totalFulfilled,
            ],
            'rows' => $rows,
            'headings' => $headings,
            'exportRows' => $exportRows,
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildLowStockReport(array $filters, bool $paginate, int $perPage): array
    {
        $selectedWarehouseId = $filters['warehouse_id'] !== '' ? (int) $filters['warehouse_id'] : null;

        $items = Item::query()
            ->with(['category', 'unit'])
            ->where('is_active', true)
            ->when($filters['category_id'] !== '', fn ($q) => $q->where('category_id', (int) $filters['category_id']))
            ->when($filters['item_id'] !== '', fn ($q) => $q->whereKey((int) $filters['item_id']))
            ->withSum(['stocks as stocks_sum_quantity' => function ($query) use ($selectedWarehouseId): void {
                if ($selectedWarehouseId !== null) {
                    $query->where('warehouse_id', $selectedWarehouseId);
                }
            }], 'quantity')
            ->orderBy('name')
            ->get();

        $lowStockItems = $items
            ->map(function (Item $item): ?Item {
                $qty = round((float) ($item->stocks_sum_quantity ?? 0), 2);
                $min = round((float) $item->min_stock, 2);

                if ($qty > $min) {
                    return null;
                }

                $shortage = round(max(0, $min - $qty), 2);
                $item->setAttribute('computed_stock', $qty);
                $item->setAttribute('shortage_qty', $shortage);
                $item->setAttribute('restock_cost', round($shortage * (float) $item->purchase_price, 2));

                return $item;
            })
            ->filter()
            ->sortBy([
                ['computed_stock', 'asc'],
                ['shortage_qty', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        $outOfStockCount = $lowStockItems->filter(fn (Item $i): bool => (float) $i->getAttribute('computed_stock') <= 0)->count();
        $totalRestockCost = round((float) $lowStockItems->sum(fn (Item $i) => (float) $i->getAttribute('restock_cost')), 2);

        $rows = $paginate ? $this->paginateCollection($lowStockItems, $perPage) : $lowStockItems;

        $headings = [
            'SKU',
            'Nama Barang',
            'Kategori',
            'Stok Saat Ini',
            'Batas Minimum',
            'Kekurangan',
            'Satuan',
            'Status',
            'Estimasi Biaya Restock (Rp)',
        ];

        $exportRows = $lowStockItems->map(function (Item $item): array {
            $qty = (float) $item->getAttribute('computed_stock');
            $shortage = (float) $item->getAttribute('shortage_qty');

            return [
                $item->sku_code,
                $item->name,
                $item->category?->name ?? '-',
                $qty,
                round((float) $item->min_stock, 2),
                $shortage,
                $item->unit?->abbreviation ?? '-',
                $qty <= 0 ? 'Stok Habis' : 'Stok Kritis',
                (float) $item->getAttribute('restock_cost'),
            ];
        })->all();

        return [
            'title' => 'Laporan Barang di Bawah / Sama Batas Minimum',
            'summary' => [
                'row_count' => $lowStockItems->count(),
                'out_of_stock_count' => $outOfStockCount,
                'total_restock_cost' => $totalRestockCost,
            ],
            'rows' => $rows,
            'headings' => $headings,
            'exportRows' => $exportRows,
        ];
    }

    /**
     * @param  Collection<int, mixed>  $items
     */
    private function paginateCollection(Collection $items, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $sliced = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return (new LengthAwarePaginator($sliced, $items->count(), $perPage, $page, [
            'path' => request()->url(),
        ]))->withQueryString();
    }
}
