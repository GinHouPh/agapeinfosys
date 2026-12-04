<?php

namespace App\Models\HelpDesk;

use App\Enums\Crm\CrmPriority;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdSlaPolicy extends Model
{
    use HasFactory;

    protected $table = 'hd_sla_policies';

    protected $fillable = [
        'name',
        'holiday_list_id',
        'start_date',
        'end_date',
        'is_default',
        'rank',
        'default_priority',
        'apply_for_resolution',
        'conditions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_default' => 'boolean',
            'rank' => 'integer',
            'default_priority' => CrmPriority::class,
            'apply_for_resolution' => 'boolean',
            'conditions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function holidayList(): BelongsTo
    {
        return $this->belongsTo(HdHolidayList::class, 'holiday_list_id');
    }

    public function priorities(): HasMany
    {
        return $this->hasMany(HdSlaPriority::class, 'sla_policy_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(HdSlaSchedule::class, 'sla_policy_id');
    }
}
