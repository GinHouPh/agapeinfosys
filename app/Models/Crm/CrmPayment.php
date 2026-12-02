<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmPaymentMethod;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmPayment extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'payment_reference';

    protected string $crmCodePrefix = 'PAY';

    protected $fillable = [
        'payment_reference',
        'invoice_id',
        'amount',
        'payment_date',
        'payment_method',
        'transaction_reference',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'payment_method' => CrmPaymentMethod::class,
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CrmInvoice::class, 'invoice_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
