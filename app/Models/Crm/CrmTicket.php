<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmTicket extends Model
{
    use GeneratesCrmCode, HasFactory;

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
        'category',
        'priority',
        'status',
        'assigned_to',
        'sla_due_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => CrmPriority::class,
            'status' => CrmTicketStatus::class,
            'sla_due_at' => 'datetime',
            'resolved_at' => 'datetime',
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
}
