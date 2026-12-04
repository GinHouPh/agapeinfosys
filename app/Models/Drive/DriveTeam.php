<?php

namespace App\Models\Drive;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DriveTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'owner_id',
        'is_personal',
        'is_public',
        'storage_used_bytes',
        'quota_bytes',
        'icon',
    ];

    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
            'is_public' => 'boolean',
            'storage_used_bytes' => 'integer',
            'quota_bytes' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(DriveTeamMember::class, 'drive_team_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DriveItem::class, 'drive_team_id');
    }

    public function hasQuotaFor(int $additionalBytes): bool
    {
        if ($this->quota_bytes <= 0) {
            return true;
        }

        return ($this->storage_used_bytes + $additionalBytes) <= $this->quota_bytes;
    }

    public function usagePercent(): float
    {
        if ($this->quota_bytes <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->storage_used_bytes / $this->quota_bytes) * 100, 1));
    }
}
