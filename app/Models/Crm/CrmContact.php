<?php

namespace App\Models\Crm;

use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmContact extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, SoftDeletes;

    protected string $crmCodeColumn = 'contact_code';

    protected string $crmCodePrefix = 'CNT';

    protected $fillable = [
        'contact_code',
        'company_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'alternate_email',
        'phone',
        'whatsapp',
        'designation',
        'department',
        'linkedin_url',
        'contact_type',
        'is_decision_maker',
        'status',
        'assigned_to',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_decision_maker' => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'company_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'contact_id');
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
