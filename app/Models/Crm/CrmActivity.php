<?php

namespace App\Models\Crm;

use App\Enums\Crm\CrmActivityStatus;
use App\Enums\Crm\CrmActivityType;
use App\Enums\Crm\CrmPriority;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CrmActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject',
        'type',
        'status',
        'priority',
        'start_at',
        'due_at',
        'completed_at',
        'description',
        'subject_type',
        'subject_id',
        'assigned_to',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CrmActivityType::class,
            'status' => CrmActivityStatus::class,
            'priority' => CrmPriority::class,
            'start_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function subjectRecord(): MorphTo
    {
        return $this->morphTo('subject');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
