<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpWorkOrderStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpWorkOrder extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'work_order_number';

    protected string $erpCodePrefix = 'WO';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'work_order_number',
        'company_id',
        'bom_id',
        'production_item_id',
        'sales_order_id',
        'source_warehouse_id',
        'target_warehouse_id',
        'qty',
        'produced_qty',
        'planned_start_date',
        'expected_delivery_date',
        'status',
        'remarks',
        'submitted_at',
        'completed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'produced_qty' => 'decimal:3',
            'planned_start_date' => 'date',
            'expected_delivery_date' => 'date',
            'status' => ErpWorkOrderStatus::class,
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(ErpBom::class, 'bom_id');
    }

    public function productionItem(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'production_item_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(ErpSalesOrder::class, 'sales_order_id');
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'source_warehouse_id');
    }

    public function targetWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'target_warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
