<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpStockLedgerEntry extends Model
{
    protected $fillable = [
        'company_id',
        'item_id',
        'warehouse_id',
        'posting_date',
        'posting_time',
        'voucher_type',
        'voucher_id',
        'voucher_number',
        'actual_qty',
        'qty_after_transaction',
        'incoming_rate',
        'valuation_rate',
        'stock_value',
        'stock_value_difference',
        'is_cancelled',
    ];

    protected function casts(): array
    {
        return [
            'posting_date' => 'date',
            'actual_qty' => 'decimal:3',
            'qty_after_transaction' => 'decimal:3',
            'incoming_rate' => 'decimal:2',
            'valuation_rate' => 'decimal:2',
            'stock_value' => 'decimal:2',
            'stock_value_difference' => 'decimal:2',
            'is_cancelled' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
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
