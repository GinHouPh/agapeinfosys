<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpOrderStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpSalesOrder extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'order_number';

    protected string $erpCodePrefix = 'SO';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'order_number',
        'company_id',
        'customer_id',
        'transaction_date',
        'delivery_date',
        'currency',
        'tax_template_id',
        'subtotal',
        'tax_amount',
        'grand_total',
        'per_delivered',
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
            'delivery_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'per_delivered' => 'decimal:2',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(ErpCustomer::class, 'customer_id');
    }

    public function taxTemplate(): BelongsTo
    {
        return $this->belongsTo(ErpTaxTemplate::class, 'tax_template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpSalesOrderItem::class, 'sales_order_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
