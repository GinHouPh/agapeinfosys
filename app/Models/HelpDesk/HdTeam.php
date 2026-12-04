<?php

namespace App\Models\HelpDesk;

use App\Models\Crm\CrmTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdTeam extends Model
{
    use HasFactory;

    protected $table = 'hd_teams';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'assignment_strategy',
        'ignore_restrictions',
        'is_active',
        'last_assigned_user_id',
    ];

    protected function casts(): array
    {
        return [
            'ignore_restrictions' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'hd_team_members', 'team_id', 'user_id')
            ->withPivot('is_lead')
            ->withTimestamps();
    }

    public function lastAssignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_assigned_user_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'team_id');
    }
}
