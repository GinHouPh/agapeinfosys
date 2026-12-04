<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpStockEntryItem extends Model
{
    protected $fillable = [
        'stock_entry_id',
        'item_id',
        'source_warehouse_id',
        'target_warehouse_id',
        'qty',
        'basic_rate',
        'amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'basic_rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function stockEntry(): BelongsTo
    {
        return $this->belongsTo(ErpStockEntry::class, 'stock_entry_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'source_warehouse_id');
    }

    public function targetWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'target_warehouse_id');
    }
}
