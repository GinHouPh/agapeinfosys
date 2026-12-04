<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdSlaPriority extends Model
{
    use HasFactory;

    protected $table = 'hd_sla_priorities';

    protected $fillable = [
        'sla_policy_id',
        'priority',
        'first_response_minutes',
        'resolution_minutes',
    ];

    protected function casts(): array
    {
        return [
            'first_response_minutes' => 'integer',
            'resolution_minutes' => 'integer',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(HdSlaPolicy::class, 'sla_policy_id');
    }
}
