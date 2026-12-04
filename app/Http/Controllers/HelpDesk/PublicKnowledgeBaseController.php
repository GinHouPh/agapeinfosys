<?php

namespace App\Http\Controllers\HelpDesk;

use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdKbCategory;
use App\Models\HelpDesk\HdSetting;
use App\Services\HelpDesk\HdKnowledgeBaseService;
use App\Services\HelpDesk\HdSlaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PublicKnowledgeBaseController extends Controller
{
    public function __construct(
        private readonly HdKnowledgeBaseService $kb,
        private readonly HdSlaService $sla,
    ) {}

    public function index(Request $request): View
    {
        $this->ensureKnowledgeBaseAccessible($request);

        $user = $request->user();
        $categories = HdKbCategory::query()
            ->whereNull('parent_id')
            ->withCount(['articles' => fn ($q) => $q->published()->visibleTo($user)])
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $featured = HdKbArticle::query()
            ->with('category')
            ->published()
            ->visibleTo($user)
            ->where('is_pinned', true)
            ->orderBy('pinned_order')
            ->limit(6)
            ->get();

        $popular = HdKbArticle::query()
            ->with('category')
            ->published()
            ->visibleTo($user)
            ->orderByDesc('views')
            ->limit(6)
            ->get();

        $latest = HdKbArticle::query()
            ->with('category')
            ->published()
            ->visibleTo($user)
            ->latest('published_at')
            ->limit(6)
            ->get();

        $query = trim((string) $request->query('q', ''));
        $searchResults = $query !== '' ? $this->kb->search($query, $user, 20) : collect();

        return view('help.index', [
            'settings' => HdSetting::allSettings(),
            'categories' => $categories,
            'featured' => $featured,
            'popular' => $popular,
            'latest' => $latest,
            'query' => $query,
            'searchResults' => $searchResults,
            'outsideHours' => (bool) HdSetting::getValue('enable_outside_hours_banner', true) && $this->sla->isOutsideWorkingHours(),
        ]);
    }

    public function category(Request $request, HdKbCategory $category): View
    {
        $this->ensureKnowledgeBaseAccessible($request);
        $user = $request->user();

        $articles = $category->articles()
            ->published()
            ->visibleTo($user)
            ->paginate(15);

        return view('help.category', [
            'category' => $category->load('children'),
            'articles' => $articles,
            'settings' => HdSetting::allSettings(),
        ]);
    }

    public function article(Request $request, HdKbArticle $article): View
    {
        $this->ensureKnowledgeBaseAccessible($request);
        $this->authorizeArticleView($article, $request);

        $article->increment('views');
        $article->load(['category', 'author']);

        $helpfulCount = $article->feedback()->where('vote', 1)->count();
        $notHelpfulCount = $article->feedback()->where('vote', 2)->count();

        $related = HdKbArticle::query()
            ->published()
            ->visibleTo($request->user())
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->limit(4)
            ->get();

        return view('help.article', [
            'article' => $article,
            'helpfulCount' => $helpfulCount,
            'notHelpfulCount' => $notHelpfulCount,
            'related' => $related,
            'settings' => HdSetting::allSettings(),
        ]);
    }

    public function markdown(Request $request, HdKbArticle $article): Response
    {
        $this->ensureKnowledgeBaseAccessible($request);
        $this->authorizeArticleView($article, $request);

        return response($this->kb->toMarkdown($article->load('category')), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }

    public function searchJson(Request $request): JsonResponse
    {
        $this->ensureKnowledgeBaseAccessible($request);
        $query = trim((string) $request->query('q', ''));
        $results = $this->kb->search($query, $request->user(), 6);

        return response()->json([
            'articles' => $results->map(fn (HdKbArticle $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'excerpt' => Str::limit((string) ($a->excerpt ?: strip_tags($a->content)), 120),
                'category' => $a->category?->name,
                'url' => route('help.article', $a->slug),
            ]),
        ]);
    }

    public function vote(Request $request, HdKbArticle $article): RedirectResponse
    {
        $this->ensureKnowledgeBaseAccessible($request);
        $this->authorizeArticleView($article, $request);

        if (! $request->user() && ! (bool) HdSetting::getValue('allow_anonymous_article_voting', true)) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'vote' => ['required', 'integer', 'in:1,2'],
        ]);

        $visitorId = (string) ($request->cookie('hd_visitor') ?: Str::uuid());
        $this->kb->recordVote($article, (int) $validated['vote'], $request->user(), $visitorId);

        return back()
            ->withCookie(cookie('hd_visitor', $visitorId, 60 * 24 * 365))
            ->with('status', 'Thank you for your feedback on this article.');
    }

    private function ensureKnowledgeBaseAccessible(Request $request): void
    {
        if (! (bool) HdSetting::getValue('public_knowledge_base', true) && $request->user() === null) {
            abort(403, 'Knowledge Base requires authentication.');
        }
    }

    private function authorizeArticleView(HdKbArticle $article, Request $request): void
    {
        $isVisible = HdKbArticle::query()
            ->whereKey($article->id)
            ->published()
            ->visibleTo($request->user())
            ->exists();

        abort_unless($isVisible, 404);
    }
}
