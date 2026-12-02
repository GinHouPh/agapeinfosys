<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmProposalStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmProposal extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'proposal_number';

    protected string $crmCodePrefix = 'PRP';

    protected $fillable = [
        'proposal_number',
        'title',
        'company_id',
        'contact_id',
        'deal_id',
        'estimated_value',
        'currency',
        'submitted_date',
        'expiry_date',
        'status',
        'executive_summary',
        'scope_of_work',
        'deliverables',
        'timeline',
        'pricing_summary',
        'terms_conditions',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'decimal:2',
            'submitted_date' => 'date',
            'expiry_date' => 'date',
            'status' => CrmProposalStatus::class,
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

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
