<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmContractStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmContract extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'contract_number';

    protected string $crmCodePrefix = 'CTR';

    protected $fillable = [
        'contract_number',
        'title',
        'company_id',
        'contact_id',
        'deal_id',
        'proposal_id',
        'contract_type',
        'start_date',
        'end_date',
        'renewal_date',
        'value',
        'currency',
        'status',
        'terms',
        'document_path',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'renewal_date' => 'date',
            'value' => 'decimal:2',
            'status' => CrmContractStatus::class,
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

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CrmProposal::class, 'proposal_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
