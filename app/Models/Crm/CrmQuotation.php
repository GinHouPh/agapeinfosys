<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmQuotationStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmQuotation extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'quotation_number';

    protected string $crmCodePrefix = 'QT';

    protected $fillable = [
        'quotation_number',
        'company_id',
        'contact_id',
        'deal_id',
        'quotation_date',
        'valid_until',
        'currency',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'status',
        'payment_terms',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'status' => CrmQuotationStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'company_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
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
        return $this->hasMany(CrmQuotationItem::class, 'quotation_id');
    }
}
