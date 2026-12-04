<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgreementStatus;
use App\Enums\HelpDesk\HdTicketSource;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\Crm\Concerns\TracksCrmStatusAndSla;
use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdSlaPolicy;
use App\Models\HelpDesk\HdTeam;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Models\HelpDesk\HdTicketType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmTicket extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, TracksCrmStatusAndSla;

    protected function slaTargetType(): ?string
    {
        return 'ticket';
    }

    protected string $crmCodeColumn = 'ticket_number';

    protected string $crmCodePrefix = 'TKT';

    protected $fillable = [
        'ticket_number',
        'subject',
        'description',
        'company_id',
        'contact_id',
        'project_id',
        'user_id',
        'raised_by',
        'source',
        'entry_point',
        'source_article_id',
        'category',
        'ticket_type_id',
        'template_id',
        'priority',
        'status',
        'assigned_to',
        'team_id',
        'sla_id',
        'sla_due_at',
        'agreement_status',
        'response_by',
        'resolution_by',
        'on_hold_since',
        'total_hold_seconds',
        'first_response_time_seconds',
        'resolution_time_seconds',
        'resolved_at',
        'resolution_details',
        'is_merged',
        'merged_with_id',
        'ticket_split_from_id',
        'tags',
        'custom_fields',
        'feedback_rating',
        'feedback_option',
        'feedback_comment',
        'feedback_token',
        'last_customer_reply_at',
        'last_agent_reply_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => CrmPriority::class,
            'status' => CrmTicketStatus::class,
            'source' => HdTicketSource::class,
            'agreement_status' => HdAgreementStatus::class,
            'sla_due_at' => 'datetime',
            'response_by' => 'datetime',
            'resolution_by' => 'datetime',
            'on_hold_since' => 'datetime',
            'first_responded_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'last_customer_reply_at' => 'datetime',
            'last_agent_reply_at' => 'datetime',
            'is_merged' => 'boolean',
            'total_hold_seconds' => 'integer',
            'first_response_time_seconds' => 'integer',
            'resolution_time_seconds' => 'integer',
            'feedback_rating' => 'integer',
            'tags' => 'array',
            'custom_fields' => 'array',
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(CrmProject::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CrmTicketReply::class, 'ticket_id')->orderBy('id');
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(HdTicketType::class, 'ticket_type_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HdTicketTemplate::class, 'template_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(HdTeam::class, 'team_id');
    }

    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(HdSlaPolicy::class, 'sla_id');
    }

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(HdKbArticle::class, 'source_article_id');
    }

    public function mergedWith(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_with_id');
    }

    public function mergedTickets(): HasMany
    {
        return $this->hasMany(self::class, 'merged_with_id');
    }

    public function splitFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ticket_split_from_id');
    }
}
