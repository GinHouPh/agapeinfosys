<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpJournalEntryLine extends Model
{
    protected $fillable = [
        'journal_entry_id',
        'account_id',
        'cost_center_id',
        'party_type',
        'party_id',
        'debit',
        'credit',
        'remarks',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'account_id');
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(ErpCostCenter::class, 'cost_center_id');
    }
}
