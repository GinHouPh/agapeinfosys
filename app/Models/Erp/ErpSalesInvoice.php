<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpInvoiceStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpSalesInvoice extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'invoice_number';

    protected string $erpCodePrefix = 'SINV';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'invoice_number',
        'company_id',
        'customer_id',
        'sales_order_id',
        'posting_date',
        'due_date',
        'currency',
        'tax_template_id',
        'subtotal',
        'tax_amount',
        'grand_total',
        'paid_amount',
        'update_stock',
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
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'update_stock' => 'boolean',
            'status' => ErpInvoiceStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getOutstandingAmountAttribute(): float
    {
        return max(0, round((float) $this->grand_total - (float) $this->paid_amount, 2));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(ErpCustomer::class, 'customer_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(ErpSalesOrder::class, 'sales_order_id');
    }

    public function taxTemplate(): BelongsTo
    {
        return $this->belongsTo(ErpTaxTemplate::class, 'tax_template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpSalesInvoiceItem::class, 'sales_invoice_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
