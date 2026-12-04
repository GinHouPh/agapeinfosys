<?php

namespace App\Models\HelpDesk;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdKbArticleFeedback extends Model
{
    use HasFactory;

    protected $table = 'hd_kb_article_feedback';

    protected $fillable = [
        'article_id',
        'user_id',
        'visitor_id',
        'vote',
    ];

    protected function casts(): array
    {
        return [
            'vote' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(HdKbArticle::class, 'article_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
