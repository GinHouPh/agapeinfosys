<?php

namespace App\Models\HelpDesk;

use App\Enums\HelpDesk\HdArticleStatus;
use App\Enums\HelpDesk\HdArticleVisibility;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdKbArticle extends Model
{
    use HasFactory;

    protected $table = 'hd_kb_articles';

    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'visibility',
        'views',
        'weight',
        'is_pinned',
        'pinned_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => HdArticleStatus::class,
            'visibility' => HdArticleVisibility::class,
            'views' => 'integer',
            'weight' => 'integer',
            'is_pinned' => 'boolean',
            'pinned_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HdKbCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(HdKbArticleFeedback::class, 'article_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', HdArticleStatus::Published->value);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query->where('visibility', HdArticleVisibility::Public->value);
        }

        if ($user->is_admin || $user->hasPermission('helpdesk.tickets.manage') || $user->hasPermission('helpdesk.kb.manage')) {
            return $query;
        }

        return $query->whereIn('visibility', [
            HdArticleVisibility::Public->value,
            HdArticleVisibility::Customers->value,
        ]);
    }
}
