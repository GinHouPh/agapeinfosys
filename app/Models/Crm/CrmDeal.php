<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmDealStage;
use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmPriority;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\Crm\Concerns\TracksCrmStatusAndSla;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmDeal extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, SoftDeletes, TracksCrmStatusAndSla;

    protected function trackedStatusField(): string
    {
        return 'stage';
    }

    protected function slaTargetType(): ?string
    {
        return 'deal';
    }

    protected string $crmCodeColumn = 'deal_code';

    protected string $crmCodePrefix = 'DL';

    protected $fillable = [
        'deal_code',
        'title',
        'company_id',
        'contact_id',
        'lead_id',
        'service_id',
        'campaign_id',
        'stage',
        'status',
        'value',
        'currency',
        'probability',
        'expected_close_date',
        'closed_at',
        'lost_reason',
        'priority',
        'owner_id',
        'description',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stage' => CrmDealStage::class,
            'status' => CrmDealStatus::class,
            'priority' => CrmPriority::class,
            'value' => 'decimal:2',
            'probability' => 'integer',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    public function getWeightedValueAttribute(): float
    {
        return round((float) $this->value * ($this->probability / 100), 2);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'company_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CrmCampaign::class, 'campaign_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(CrmQuotation::class, 'deal_id');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(CrmProposal::class, 'deal_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(CrmContract::class, 'deal_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(CrmProject::class, 'deal_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject');
    }

    public function communications(): MorphMany
    {
        return $this->morphMany(CrmCommunication::class, 'subject');
    }
}
