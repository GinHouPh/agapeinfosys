<?php

namespace App\Services\HelpDesk;

use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdKbArticleFeedback;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class HdKnowledgeBaseService
{
    /**
     * @return Collection<int, HdKbArticle>
     */
    public function search(string $query, ?User $user = null, int $limit = 10): Collection
    {
        $term = trim($query);
        if ($term === '') {
            return collect();
        }

        $like = '%'.$term.'%';

        $articles = HdKbArticle::query()
            ->with('category')
            ->published()
            ->visibleTo($user)
            ->where(function ($q) use ($like): void {
                $q->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('content', 'like', $like);
            })
            ->limit(50)
            ->get();

        $lowerTerm = mb_strtolower($term);

        return $articles
            ->sortByDesc(function (HdKbArticle $article) use ($lowerTerm): int {
                $score = 0;
                $title = mb_strtolower($article->title);
                $excerpt = mb_strtolower((string) $article->excerpt);

                if (str_contains($title, $lowerTerm)) {
                    $score += 100;
                }
                if (str_contains($excerpt, $lowerTerm)) {
                    $score += 30;
                }
                if ($article->is_pinned) {
                    $score += 20;
                }

                return $score + min(25, (int) floor($article->views / 10)) + $article->weight;
            })
            ->take($limit)
            ->values();
    }

    public function recordVote(HdKbArticle $article, int $vote, ?User $user = null, ?string $visitorId = null): HdKbArticleFeedback
    {
        $vote = in_array($vote, [1, 2], true) ? $vote : 1;

        if ($user !== null) {
            return HdKbArticleFeedback::query()->updateOrCreate(
                ['article_id' => $article->id, 'user_id' => $user->id],
                ['vote' => $vote],
            );
        }

        $visitorId = $visitorId ?: Str::uuid()->toString();

        return HdKbArticleFeedback::query()->updateOrCreate(
            ['article_id' => $article->id, 'visitor_id' => $visitorId],
            ['vote' => $vote],
        );
    }

    public function toMarkdown(HdKbArticle $article): string
    {
        $category = $article->category?->name ?? 'General';
        $plainBody = trim(strip_tags(str_replace(['</p>', '</h1>', '</h2>', '</h3>', '</li>', '<br>', '<br/>'], "\n\n", $article->content)));

        return "# {$article->title}\n\n"
            ."Category: {$category}\n\n"
            ."{$plainBody}\n";
    }
}
