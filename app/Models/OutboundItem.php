<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'outbound_transaction_id',
        'item_id',
        'location_id',
        'requested_qty',
        'fulfilled_qty',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_qty' => 'decimal:2',
            'fulfilled_qty' => 'decimal:2',
        ];
    }

    public function outboundTransaction(): BelongsTo
    {
        return $this->belongsTo(OutboundTransaction::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
