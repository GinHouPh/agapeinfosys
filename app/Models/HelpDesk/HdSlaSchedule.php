<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdSlaSchedule extends Model
{
    use HasFactory;

    protected $table = 'hd_sla_schedules';

    protected $fillable = [
        'sla_policy_id',
        'workday',
        'start_time',
        'end_time',
        'break_start',
        'break_end',
        'is_working_day',
    ];

    protected function casts(): array
    {
        return [
            'is_working_day' => 'boolean',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(HdSlaPolicy::class, 'sla_policy_id');
    }
}
