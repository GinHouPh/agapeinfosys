<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpJournalEntry extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'entry_number';

    protected string $erpCodePrefix = 'JE';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'entry_number',
        'company_id',
        'fiscal_year_id',
        'voucher_type',
        'posting_date',
        'reference_number',
        'reference_date',
        'total_debit',
        'total_credit',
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
            'reference_date' => 'date',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'status' => ErpDocStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(ErpFiscalYear::class, 'fiscal_year_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ErpJournalEntryLine::class, 'journal_entry_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
