<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CrmStatusChangeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_type',
        'subject_id',
        'field_name',
        'from_status',
        'to_status',
        'duration_seconds',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    public function subjectRecord(): MorphTo
    {
        return $this->morphTo('subject');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function formattedDuration(): string
    {
        if ($this->duration_seconds === null) {
            return '—';
        }

        $seconds = $this->duration_seconds;
        if ($seconds < 60) {
            return "{$seconds}s";
        }
        if ($seconds < 3600) {
            return round($seconds / 60).'m';
        }
        if ($seconds < 86400) {
            return round($seconds / 3600, 1).'h';
        }

        return round($seconds / 86400, 1).'d';
    }
}
