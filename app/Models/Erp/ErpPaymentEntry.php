<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpPaymentType;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpPaymentEntry extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'payment_number';

    protected string $erpCodePrefix = 'PE';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'payment_number',
        'company_id',
        'payment_type',
        'posting_date',
        'party_type',
        'party_id',
        'paid_from_account_id',
        'paid_to_account_id',
        'paid_amount',
        'payment_method',
        'reference_no',
        'reference_date',
        'reference_doctype',
        'reference_doc_id',
        'status',
        'remarks',
        'submitted_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_type' => ErpPaymentType::class,
            'posting_date' => 'date',
            'reference_date' => 'date',
            'paid_amount' => 'decimal:2',
            'status' => ErpDocStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function paidFromAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'paid_from_account_id');
    }

    public function paidToAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'paid_to_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
