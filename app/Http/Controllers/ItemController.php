<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Items\StoreItemRequest;
use App\Http\Requests\Items\UpdateItemRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ItemController extends Controller
{
    use LogsAudit;

    private const STOCK_SUM_SQL = 'COALESCE((SELECT SUM(quantity) FROM item_stocks WHERE item_stocks.item_id = items.id), 0)';

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryFilter = trim((string) $request->query('category_id', ''));
        $stockStatusFilter = trim((string) $request->query('stock_status', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Item::query()
            ->with(['category', 'unit'])
            ->withSum('stocks', 'quantity');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('sku_code', $like, $term)
                    ->orWhere('name', $like, $term);
            });
        }

        if ($categoryFilter !== '') {
            $query->where('category_id', (int) $categoryFilter);
        }

        if ($stockStatusFilter === 'out_of_stock') {
            $query->whereRaw(self::STOCK_SUM_SQL.' <= 0');
        } elseif ($stockStatusFilter === 'low_stock') {
            $query->whereRaw(self::STOCK_SUM_SQL.' > 0 AND '.self::STOCK_SUM_SQL.' <= items.min_stock');
        } elseif ($stockStatusFilter === 'in_stock') {
            $query->whereRaw(self::STOCK_SUM_SQL.' > items.min_stock');
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $items = $query->orderBy('name')->paginate(12)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();

        $totalItems = Item::query()->count();
        $criticalOrEmptyCount = Item::query()
            ->where('is_active', true)
            ->whereRaw(self::STOCK_SUM_SQL.' <= items.min_stock')
            ->count();

        return view('items.index', [
            'items' => $items,
            'categories' => $categories,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'stockStatusFilter' => $stockStatusFilter,
            'statusFilter' => $statusFilter,
            'totalItems' => $totalItems,
            'criticalOrEmptyCount' => $criticalOrEmptyCount,
        ]);
    }

    public function create(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $units = Unit::query()->where('is_active', true)->orderBy('name')->get();

        return view('items.create', [
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('items', 'public')
            : null;

        $item = DB::transaction(function () use ($validated, $imagePath, $request): Item {
            $created = Item::query()->create([
                'sku_code' => strtoupper(trim($validated['sku_code'])),
                'name' => trim($validated['name']),
                'category_id' => (int) $validated['category_id'],
                'unit_id' => (int) $validated['unit_id'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'min_stock' => $validated['min_stock'],
                'description' => $this->nullableString($validated, 'description'),
                'image_path' => $imagePath,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'items', $created->id, null, [
                'sku_code' => $created->sku_code,
                'name' => $created->name,
                'category_id' => $created->category_id,
                'unit_id' => $created->unit_id,
                'purchase_price' => $created->purchase_price,
                'selling_price' => $created->selling_price,
                'min_stock' => $created->min_stock,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$item->name} ({$item->sku_code}) berhasil ditambahkan.");
    }

    public function show(Item $item): View
    {
        $item->load(['category', 'unit']);

        $stocks = $item->stocks()
            ->with(['warehouse', 'location'])
            ->orderByDesc('quantity')
            ->get();

        $recentLedgers = $item->stockLedgers()
            ->with(['warehouse', 'location', 'creator'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('items.show', [
            'item' => $item,
            'stocks' => $stocks,
            'recentLedgers' => $recentLedgers,
        ]);
    }

    public function edit(Item $item): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();

        return view('items.edit', [
            'item' => $item,
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $validated = $request->validated();
        $newImagePath = $item->image_path;

        if ($request->boolean('remove_image') && $item->image_path) {
            Storage::disk('public')->delete($item->image_path);
            $newImagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $newImagePath = $request->file('image')->store('items', 'public');
        }

        DB::transaction(function () use ($validated, $item, $newImagePath, $request): void {
            $oldValues = [
                'sku_code' => $item->sku_code,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'unit_id' => $item->unit_id,
                'purchase_price' => $item->purchase_price,
                'selling_price' => $item->selling_price,
                'min_stock' => $item->min_stock,
                'is_active' => $item->is_active,
            ];

            $item->update([
                'sku_code' => strtoupper(trim($validated['sku_code'])),
                'name' => trim($validated['name']),
                'category_id' => (int) $validated['category_id'],
                'unit_id' => (int) $validated['unit_id'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'min_stock' => $validated['min_stock'],
                'description' => $this->nullableString($validated, 'description'),
                'image_path' => $newImagePath,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'items', $item->id, $oldValues, [
                'sku_code' => $item->sku_code,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'unit_id' => $item->unit_id,
                'purchase_price' => $item->purchase_price,
                'selling_price' => $item->selling_price,
                'min_stock' => $item->min_stock,
                'is_active' => $item->is_active,
            ]);
        });

        return redirect()
            ->route('items.index')
            ->with('success', "Data barang {$item->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Item $item): RedirectResponse
    {
        $oldStatus = $item->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($item, $oldStatus, $newStatus, $request): void {
            $item->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'items', $item->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$item->name} berhasil {$label}.");
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        if ($item->stocks()->where('quantity', '>', 0)->exists()) {
            return redirect()
                ->route('items.index')
                ->with('error', "Barang {$item->name} masih memiliki saldo stok aktif. Nolkan stok terlebih dahulu sebelum menghapus.");
        }

        DB::transaction(function () use ($item, $request): void {
            $oldValues = [
                'sku_code' => $item->sku_code,
                'name' => $item->name,
            ];

            $item->update(['is_active' => false]);
            $item->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'items', $item->id, $oldValues);
        });

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$item->name} berhasil dihapus.");
    }
}
