<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sku_code',
        'name',
        'category_id',
        'unit_id',
        'purchase_price',
        'selling_price',
        'min_stock',
        'description',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ItemStock::class);
    }

    public function stockLedgers(): HasMany
    {
        return $this->hasMany(StockLedger::class);
    }

    public function inboundItems(): HasMany
    {
        return $this->hasMany(InboundItem::class);
    }

    public function outboundItems(): HasMany
    {
        return $this->hasMany(OutboundItem::class);
    }

    public function stockOpnameItems(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    /**
     * Resolve total available stock across all locations without triggering N+1 when pre-aggregated.
     */
    public function totalStock(): float
    {
        if (array_key_exists('stocks_sum_quantity', $this->attributes)) {
            return (float) ($this->attributes['stocks_sum_quantity'] ?? 0);
        }

        if ($this->relationLoaded('stocks')) {
            return (float) $this->stocks->sum('quantity');
        }

        return (float) $this->stocks()->sum('quantity');
    }

    /**
     * Compute stock status label and semantic style token relative to min_stock.
     *
     * @return array{key: string, label: string, classes: string, dot: string}
     */
    public function stockStatus(): array
    {
        $total = $this->totalStock();
        $minStock = (float) $this->min_stock;

        if ($total <= 0) {
            return [
                'key' => 'out_of_stock',
                'label' => 'Stok Habis',
                'classes' => 'border-red-200 bg-red-50 text-red-800',
                'dot' => 'bg-red-700',
            ];
        }

        if ($total <= $minStock) {
            return [
                'key' => 'low_stock',
                'label' => 'Stok Kritis',
                'classes' => 'border-amber-200 bg-amber-50 text-amber-800',
                'dot' => 'bg-amber-600',
            ];
        }

        return [
            'key' => 'in_stock',
            'label' => 'Stok Aman',
            'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'dot' => 'bg-emerald-700',
        ];
    }
}
