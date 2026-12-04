@extends('layouts.admin')

@section('title', $article->exists ? 'Edit Article' : 'New Article')
@section('heading', $article->exists ? "Edit Article: {$article->title}" : 'Create Knowledge Base Article')

@section('content')
    <form method="POST"
          action="{{ $article->exists ? route('admin.helpdesk.kb.articles.update', $article) : route('admin.helpdesk.kb.articles.store') }}"
          class="admin-card space-y-5">
        @csrf
        @if ($article->exists) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Title *</label>
                <input type="text" name="title" required value="{{ old('title', $article->title) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Category *</label>
                <select name="category_id" class="input" required>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $article->category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status</label>
                <select name="status" class="input">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(old('status', $article->status?->value) === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Visibility</label>
                <select name="visibility" class="input">
                    @foreach ($visibilities as $vis)
                        <option value="{{ $vis->value }}" @selected(old('visibility', $article->visibility?->value) === $vis->value)>{{ $vis->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Sort Weight</label>
                <input type="number" name="weight" value="{{ old('weight', $article->weight ?? 0) }}" class="input">
            </div>
            <div class="flex items-end pb-2">
                <label class="flex items-center gap-2 text-xs text-muted">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $article->is_pinned))> Pin to KB Home
                </label>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Excerpt</label>
            <textarea name="excerpt" rows="2" class="input">{{ old('excerpt', $article->excerpt) }}</textarea>
        </div>

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Content (HTML or Markdown-friendly text) *</label>
            <textarea name="content" rows="12" required class="input font-mono text-xs">{{ old('content', $article->content) }}</textarea>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('admin.helpdesk.kb.index') }}" class="tag">Back</a>
            <button type="submit" class="btn">{{ $article->exists ? 'Save Changes' : 'Publish Article' }}<span class="btn__strip"></span></button>
        </div>
    </form>
@endsection
