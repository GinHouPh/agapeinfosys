@extends('layouts.admin')

@section('title', 'Knowledge Base')
@section('heading', 'HelpDesk Knowledge Base')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.helpdesk.kb.index') }}" class="tag {{ $categoryId === null && $status === null ? 'border-accent text-accent' : '' }}">All Articles</a>
            @foreach ($statuses as $st)
                <a href="{{ route('admin.helpdesk.kb.index', ['status' => $st->value, 'category_id' => $categoryId]) }}"
                   class="tag {{ $status === $st ? 'border-accent text-accent' : '' }}">{{ $st->label() }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('help.index') }}" target="_blank" class="tag">View Public Portal</a>
            <a href="{{ route('admin.helpdesk.kb.articles.create') }}" class="btn">New Article<span class="btn__strip"></span></a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Categories</h2>
                <div class="space-y-2">
                    @foreach ($categories as $cat)
                        <div class="flex items-center justify-between rounded border border-line px-3 py-2 text-sm">
                            <a href="{{ route('admin.helpdesk.kb.index', ['category_id' => $cat->id]) }}" class="{{ $categoryId === $cat->id ? 'text-accent' : 'text-body hover:text-white' }}">
                                {{ $cat->name }}
                                <span class="text-xs text-muted">({{ $cat->articles_count }})</span>
                            </a>
                            @if (! $cat->is_system)
                                <form method="POST" action="{{ route('admin.helpdesk.kb.categories.destroy', $cat) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-muted hover:text-accent">Delete</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('admin.helpdesk.kb.categories.store') }}" class="space-y-2 border-t border-line pt-4">
                    @csrf
                    <h3 class="text-xs text-muted uppercase">Add Category</h3>
                    <input type="text" name="name" required placeholder="Category name *" class="input">
                    <select name="visibility" class="input">
                        @foreach ($visibilities as $vis)
                            <option value="{{ $vis->value }}">{{ $vis->label() }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="description" placeholder="Short description…" class="input">
                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_pinned" value="1"> Pin to KB Home
                    </label>
                    <button type="submit" class="tag border-accent text-accent w-full justify-center">Create Category</button>
                </form>
            </section>
        </div>

        <div class="lg:col-span-2">
            <div class="admin-card !p-0">
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Visibility</th>
                                <th>Views / Votes</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($articles as $article)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.helpdesk.kb.articles.edit', $article) }}" class="text-white hover:text-accent">
                                            {{ $article->title }}
                                        </a>
                                        @if ($article->is_pinned)
                                            <span class="badge badge--on ml-1">Pinned</span>
                                        @endif
                                    </td>
                                    <td class="text-muted text-xs">{{ $article->category?->name }}</td>
                                    <td><span class="badge {{ $article->status->badgeClass() }}">{{ $article->status->label() }}</span></td>
                                    <td class="text-xs text-muted">{{ $article->visibility->label() }}</td>
                                    <td class="text-xs font-mono text-body">{{ $article->views }} · 👍{{ $article->helpful_count }} / 👎{{ $article->not_helpful_count }}</td>
                                    <td class="text-right space-x-2">
                                        <a href="{{ route('admin.helpdesk.kb.articles.edit', $article) }}" class="text-xs text-accent uppercase">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 text-center text-muted">No articles found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $articles->links('partials.pagination') }}</div>
        </div>
    </div>
@endsection
