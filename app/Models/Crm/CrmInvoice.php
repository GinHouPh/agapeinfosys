<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmInvoiceStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmInvoice extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'invoice_number';

    protected string $crmCodePrefix = 'INV';

    protected $fillable = [
        'invoice_number',
        'company_id',
        'contact_id',
        'project_id',
        'quotation_id',
        'deal_id',
        'invoice_date',
        'due_date',
        'currency',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'paid_amount',
        'status',
        'payment_terms',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'status' => CrmInvoiceStatus::class,
        ];
    }

    public function getOutstandingAmountAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'company_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CrmProject::class, 'project_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(CrmQuotation::class, 'quotation_id');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CrmInvoiceItem::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CrmPayment::class, 'invoice_id');
    }
}
