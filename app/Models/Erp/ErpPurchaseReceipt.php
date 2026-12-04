<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpPurchaseReceipt extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'receipt_number';

    protected string $erpCodePrefix = 'PR';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'receipt_number',
        'company_id',
        'supplier_id',
        'purchase_order_id',
        'posting_date',
        'grand_total',
        'status',
        'remarks',
        'submitted_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'posting_date' => 'date',
            'grand_total' => 'decimal:2',
            'status' => ErpDocStatus::class,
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

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(ErpPurchaseOrder::class, 'purchase_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpPurchaseReceiptItem::class, 'purchase_receipt_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
