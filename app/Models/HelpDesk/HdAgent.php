<?php

namespace App\Models\HelpDesk;

use App\Enums\HelpDesk\HdAgentAvailability;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdAgent extends Model
{
    use HasFactory;

    protected $table = 'hd_agents';

    protected $fillable = [
        'user_id',
        'availability',
        'availability_changed_at',
        'availability_expires_at',
        'availability_changed_by',
        'timezone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'availability' => HdAgentAvailability::class,
            'availability_changed_at' => 'datetime',
            'availability_expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'availability_changed_by');
    }
}
