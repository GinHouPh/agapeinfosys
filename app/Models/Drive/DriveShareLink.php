<?php

namespace App\Models\Drive;

use App\Enums\Drive\DriveShareAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DriveShareLink extends Model
{
    protected $fillable = [
        'drive_item_id',
        'created_by',
        'token',
        'access_level',
        'password_hash',
        'expires_at',
        'is_active',
        'view_count',
        'download_count',
    ];

    protected static function booted(): void
    {
        static::creating(function (DriveShareLink $link): void {
            if (empty($link->token)) {
                $link->token = Str::random(40);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'access_level' => DriveShareAccess::class,
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'view_count' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'drive_item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccessible(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function requiresPassword(): bool
    {
        return $this->password_hash !== null && $this->password_hash !== '';
    }
}
