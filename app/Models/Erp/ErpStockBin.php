<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpStockBin extends Model
{
    protected $fillable = [
        'item_id',
        'warehouse_id',
        'actual_qty',
        'reserved_qty',
        'ordered_qty',
        'valuation_rate',
        'stock_value',
    ];

    protected function casts(): array
    {
        return [
            'actual_qty' => 'decimal:3',
            'reserved_qty' => 'decimal:3',
            'ordered_qty' => 'decimal:3',
            'valuation_rate' => 'decimal:2',
            'stock_value' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'warehouse_id');
    }
}
