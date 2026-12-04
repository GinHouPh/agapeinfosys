<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpDeliveryNoteItem extends Model
{
    protected $fillable = [
        'delivery_note_id',
        'sales_order_item_id',
        'item_id',
        'warehouse_id',
        'qty',
        'rate',
        'amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(ErpDeliveryNote::class, 'delivery_note_id');
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(ErpSalesOrderItem::class, 'sales_order_item_id');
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
