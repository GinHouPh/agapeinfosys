<?php

namespace App\Models\HelpDesk;

use App\Enums\HelpDesk\HdArticleVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdKbCategory extends Model
{
    use HasFactory;

    protected $table = 'hd_kb_categories';

    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'description',
        'icon',
        'visibility',
        'is_pinned',
        'sort_order',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => HdArticleVisibility::class,
            'is_pinned' => 'boolean',
            'sort_order' => 'integer',
            'is_system' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(HdKbArticle::class, 'category_id')->orderByDesc('is_pinned')->orderByDesc('weight')->orderBy('title');
    }
}
