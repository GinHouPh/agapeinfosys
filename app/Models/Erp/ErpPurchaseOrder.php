<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpOrderStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpPurchaseOrder extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'order_number';

    protected string $erpCodePrefix = 'PO';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'order_number',
        'company_id',
        'supplier_id',
        'transaction_date',
        'schedule_date',
        'currency',
        'tax_template_id',
        'subtotal',
        'tax_amount',
        'grand_total',
        'per_received',
        'per_billed',
        'status',
        'remarks',
        'submitted_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'schedule_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'per_received' => 'decimal:2',
            'per_billed' => 'decimal:2',
            'status' => ErpOrderStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ErpSupplier::class, 'supplier_id');
    }

    public function taxTemplate(): BelongsTo
    {
        return $this->belongsTo(ErpTaxTemplate::class, 'tax_template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpPurchaseOrderItem::class, 'purchase_order_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
