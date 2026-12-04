<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\HelpDesk\HdArticleStatus;
use App\Enums\HelpDesk\HdArticleVisibility;
use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdKbCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HelpDeskKnowledgeBaseController extends Controller
{
    public function index(Request $request): View
    {
        $categoryId = $request->query('category_id') ? (int) $request->query('category_id') : null;
        $status = HdArticleStatus::tryFrom((string) $request->query('status', ''));

        $categories = HdKbCategory::query()
            ->withCount('articles')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $articles = HdKbArticle::query()
            ->with(['category', 'author'])
            ->withCount([
                'feedback as helpful_count' => fn ($q) => $q->where('vote', 1),
                'feedback as not_helpful_count' => fn ($q) => $q->where('vote', 2),
            ])
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.helpdesk.kb.index', [
            'categories' => $categories,
            'articles' => $articles,
            'statuses' => HdArticleStatus::cases(),
            'visibilities' => HdArticleVisibility::cases(),
            'categoryId' => $categoryId,
            'status' => $status,
        ]);
    }

    public function createArticle(): View
    {
        return view('admin.helpdesk.kb.article-form', [
            'article' => new HdKbArticle([
                'status' => HdArticleStatus::Draft,
                'visibility' => HdArticleVisibility::Public,
            ]),
            'categories' => HdKbCategory::query()->orderBy('name')->get(),
            'statuses' => HdArticleStatus::cases(),
            'visibilities' => HdArticleVisibility::cases(),
        ]);
    }

    public function storeArticle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:hd_kb_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::enum(HdArticleStatus::class)],
            'visibility' => ['required', Rule::enum(HdArticleVisibility::class)],
            'weight' => ['nullable', 'integer'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['title']);
        if (HdKbArticle::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $article = HdKbArticle::query()->create([
            ...$validated,
            'slug' => $slug,
            'author_id' => auth()->id(),
            'weight' => (int) ($validated['weight'] ?? 0),
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => $validated['status'] === HdArticleStatus::Published->value ? now() : null,
        ]);

        return redirect()
            ->route('admin.helpdesk.kb.index')
            ->with('status', "Article \"{$article->title}\" created.");
    }

    public function editArticle(HdKbArticle $article): View
    {
        return view('admin.helpdesk.kb.article-form', [
            'article' => $article,
            'categories' => HdKbCategory::query()->orderBy('name')->get(),
            'statuses' => HdArticleStatus::cases(),
            'visibilities' => HdArticleVisibility::cases(),
        ]);
    }

    public function updateArticle(Request $request, HdKbArticle $article): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:hd_kb_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::enum(HdArticleStatus::class)],
            'visibility' => ['required', Rule::enum(HdArticleVisibility::class)],
            'weight' => ['nullable', 'integer'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $publishedAt = $article->published_at;
        if ($validated['status'] === HdArticleStatus::Published->value && $publishedAt === null) {
            $publishedAt = now();
        }

        $article->update([
            ...$validated,
            'weight' => (int) ($validated['weight'] ?? 0),
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => $publishedAt,
        ]);

        return redirect()
            ->route('admin.helpdesk.kb.index')
            ->with('status', "Article \"{$article->title}\" updated.");
    }

    public function destroyArticle(HdKbArticle $article): RedirectResponse
    {
        $article->delete();

        return redirect()
            ->route('admin.helpdesk.kb.index')
            ->with('status', 'Article deleted.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:hd_kb_categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', Rule::enum(HdArticleVisibility::class)],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        if (HdKbCategory::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        HdKbCategory::query()->create([
            ...$validated,
            'slug' => $slug,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return back()->with('status', 'Knowledge Base category created.');
    }

    public function destroyCategory(HdKbCategory $category): RedirectResponse
    {
        if ($category->is_system) {
            return back()->withErrors(['category' => 'The system General category cannot be deleted.']);
        }

        $general = HdKbCategory::query()->where('slug', 'general')->first();
        if ($general) {
            HdKbArticle::query()->where('category_id', $category->id)->update(['category_id' => $general->id]);
        }

        $category->delete();

        return back()->with('status', 'Category deleted and articles moved to General.');
    }
}
