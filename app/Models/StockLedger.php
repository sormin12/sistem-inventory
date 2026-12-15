<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class StockLedger extends Model
{
    use HasFactory;

    public const TYPE_IN = 'IN';

    public const TYPE_OUT = 'OUT';

    public const TYPE_TRANSFER = 'TRANSFER';

    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';

    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'warehouse_id',
        'location_id',
        'reference_type',
        'reference_id',
        'document_number',
        'type',
        'qty_in',
        'qty_out',
        'balance_after',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_in' => 'decimal:2',
            'qty_out' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $ledger): void {
            if ($ledger->created_at === null) {
                $ledger->created_at = now();
            }
        });

        static::updating(function (): void {
            throw new LogicException('Stock ledger records are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Stock ledger records are append-only and cannot be deleted.');
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
