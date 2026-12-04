<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmProjectStatus;
use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmProject extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, SoftDeletes;

    protected string $crmCodeColumn = 'project_code';

    protected string $crmCodePrefix = 'PRJ';

    protected $fillable = [
        'project_code',
        'name',
        'company_id',
        'contact_id',
        'deal_id',
        'contract_id',
        'manager_id',
        'status',
        'priority',
        'start_date',
        'deadline',
        'completed_at',
        'budget',
        'currency',
        'progress',
        'repository_url',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => CrmProjectStatus::class,
            'priority' => CrmPriority::class,
            'start_date' => 'date',
            'deadline' => 'date',
            'completed_at' => 'datetime',
            'budget' => 'decimal:2',
            'progress' => 'integer',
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

    public function contract(): BelongsTo
    {
        return $this->belongsTo(CrmContract::class, 'contract_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CrmProjectTask::class, 'project_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(CrmMilestone::class, 'project_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CrmInvoice::class, 'project_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'project_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CrmDocument::class, 'project_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject');
    }
}
