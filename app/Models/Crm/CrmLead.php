<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmPriority;
use App\Models\ContactMessage;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\Crm\Concerns\TracksCrmStatusAndSla;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmLead extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, SoftDeletes, TracksCrmStatusAndSla;

    protected function slaTargetType(): ?string
    {
        return 'lead';
    }

    protected string $crmCodeColumn = 'lead_code';

    protected string $crmCodePrefix = 'LEAD';

    protected $fillable = [
        'lead_code',
        'first_name',
        'last_name',
        'company_name',
        'email',
        'phone',
        'whatsapp',
        'website',
        'industry',
        'designation',
        'country',
        'city',
        'source',
        'source_details',
        'campaign_id',
        'interested_service',
        'estimated_budget',
        'status',
        'priority',
        'score',
        'assigned_to',
        'converted_company_id',
        'converted_contact_id',
        'converted_deal_id',
        'converted_at',
        'contact_message_id',
        'form_submission_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'landing_page',
        'requirements',
        'notes',
        'last_contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CrmLeadStatus::class,
            'priority' => CrmPriority::class,
            'estimated_budget' => 'decimal:2',
            'score' => 'integer',
            'converted_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CrmCampaign::class, 'campaign_id');
    }

    public function convertedCompany(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'converted_company_id');
    }

    public function convertedContact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'converted_contact_id');
    }

    public function convertedDeal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'converted_deal_id');
    }

    public function contactMessage(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }

    public function formSubmission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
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
