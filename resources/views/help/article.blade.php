@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <section class="pt-40 pb-8">
        <div class="shell">
            <div class="flex flex-wrap items-center gap-2 text-xs text-muted uppercase">
                <a href="{{ route('help.index') }}" class="text-accent">Help Center</a>
                <span>/</span>
                @if ($article->category)
                    <a href="{{ route('help.category', $article->category->slug) }}" class="hover:text-white">{{ $article->category->name }}</a>
                @endif
            </div>
            <h1 class="mt-3 max-w-4xl !text-4xl">{{ $article->title }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-muted">
                <span>{{ $article->views }} views</span>
                @if ($article->published_at)
                    <span>Updated {{ $article->published_at->format('d M Y') }}</span>
                @endif
                <a href="{{ route('help.article.markdown', $article->slug) }}" class="text-accent">View Markdown (.md)</a>
            </div>
        </div>
    </section>

    <div class="shell pb-24 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            @if (session('status'))
                <p class="form-status">{{ session('status') }}</p>
            @endif

            <article class="admin-card prose prose-invert max-w-none text-body">
                {!! $article->content !!}
            </article>

            <section class="admin-card flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm text-white">Was this article helpful?</h2>
                    <p class="text-xs text-muted">{{ $helpfulCount }} found helpful · {{ $notHelpfulCount }} did not</p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('help.article.vote', $article) }}">
                        @csrf
                        <input type="hidden" name="vote" value="1">
                        <button type="submit" class="tag border-accent text-accent">👍 Yes</button>
                    </form>
                    <form method="POST" action="{{ route('help.article.vote', $article) }}">
                        @csrf
                        <input type="hidden" name="vote" value="2">
                        <button type="submit" class="tag">👎 No</button>
                    </form>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <div class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Still need help?</h2>
                <p class="text-xs text-body">Our engineering support team is ready to assist you.</p>
                <a href="{{ auth()->check() ? route('dashboard.crm.tickets.index') : route('login') }}" class="btn w-full text-center">Raise a Ticket<span class="btn__strip"></span></a>
            </div>

            @if ($related->isNotEmpty())
                <div class="admin-card space-y-2">
                    <h2 class="text-sm text-white uppercase">Related Articles</h2>
                    @foreach ($related as $rel)
                        <a href="{{ route('help.article', $rel->slug) }}" class="block text-xs text-body hover:text-accent">{{ $rel->title }}</a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
@endsection
