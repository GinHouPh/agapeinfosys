<?php

namespace App\Models\Drive;

use App\Enums\Drive\DriveItemType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DriveItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'drive_team_id',
        'parent_id',
        'owner_id',
        'type',
        'name',
        'slug',
        'mime_type',
        'extension',
        'size_bytes',
        'storage_disk',
        'storage_path',
        'thumbnail_path',
        'external_url',
        'is_trashed',
        'trashed_at',
        'trashed_by',
        'last_accessed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (DriveItem $item): void {
            if (empty($item->uuid)) {
                $item->uuid = (string) Str::uuid();
            }

            if (empty($item->slug)) {
                $item->slug = Str::slug($item->name);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => DriveItemType::class,
            'size_bytes' => 'integer',
            'is_trashed' => 'boolean',
            'trashed_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(DriveTeam::class, 'drive_team_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function trashedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trashed_by');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(DrivePermission::class, 'drive_item_id');
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(DriveShareLink::class, 'drive_item_id');
    }

    public function document(): HasOne
    {
        return $this->hasOne(DriveDocument::class, 'drive_item_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DriveComment::class, 'drive_item_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(DriveActivityLog::class, 'drive_item_id');
    }

    public function crmLinks(): HasMany
    {
        return $this->hasMany(DriveCrmLink::class, 'drive_item_id');
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(DriveFavourite::class, 'drive_item_id');
    }

    public function scopeNotTrashed(Builder $query): Builder
    {
        return $query->where('is_trashed', false);
    }

    public function scopeTrashed(Builder $query): Builder
    {
        return $query->where('is_trashed', true);
    }

    public function isFolder(): bool
    {
        return $this->type === DriveItemType::Folder;
    }

    public function isDocument(): bool
    {
        return $this->type === DriveItemType::Document;
    }

    public function isLink(): bool
    {
        return $this->type === DriveItemType::Link;
    }

    public function formattedSize(): string
    {
        if ($this->isFolder()) {
            return '—';
        }

        $bytes = $this->size_bytes;
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1073741824, 2).' GB';
    }

    /**
     * Build breadcrumb chain from root to this item.
     *
     * @return list<self>
     */
    public function breadcrumbs(): array
    {
        $trail = [];
        $current = $this;
        $guard = 0;

        while ($current !== null && $guard < 30) {
            array_unshift($trail, $current);
            $current = $current->parent;
            $guard++;
        }

        return $trail;
    }
}
