<?php

namespace App\Models\Drive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DriveDocument extends Model
{
    protected $fillable = [
        'drive_item_id',
        'format',
        'content',
        'word_count',
        'last_edited_by',
    ];

    protected function casts(): array
    {
        return [
            'word_count' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'drive_item_id');
    }

    public function lastEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(DriveDocumentRevision::class, 'drive_document_id')->orderByDesc('version_number');
    }
}
