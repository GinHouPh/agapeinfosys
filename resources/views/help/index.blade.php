@extends('layouts.app')

@section('title', $settings['brand_name'] ?? 'Help Center')

@section('content')
    <section class="relative overflow-hidden pt-40 pb-14">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_25%_20%,rgba(217,4,41,0.20),transparent_55%)]" aria-hidden="true"></div>
        <div class="shell relative">
            <span class="eyebrow">Knowledge Base</span>
            <h1 class="max-w-4xl !text-4xl sm:!text-5xl">{{ $settings['kb_banner_title'] }}</h1>
            <p class="mt-4 max-w-2xl text-lg text-body">{{ $settings['kb_banner_subtitle'] }}</p>

            <form method="GET" action="{{ route('help.index') }}" class="mt-8 flex max-w-2xl gap-2">
                <input type="text" name="q" value="{{ $query }}" placeholder="Search articles, guides, and troubleshooting…" class="input">
                <button type="submit" class="btn">Search<span class="btn__strip"></span></button>
            </form>
        </div>
    </section>

    <div class="shell pb-24 space-y-12">
        @if ($outsideHours)
            <div class="admin-card border-accent/40 text-sm text-body">
                {{ $settings['outside_working_hours_message'] }}
            </div>
        @endif

        @if ($query !== '')
            <section class="space-y-4">
                <h2 class="text-xl text-white">Search results for “{{ $query }}”</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($searchResults as $article)
                        <a href="{{ route('help.article', $article->slug) }}" class="admin-card block hover:border-accent">
                            <span class="text-xs text-accent uppercase">{{ $article->category?->name }}</span>
                            <h3 class="mt-1 text-base text-white">{{ $article->title }}</h3>
                            @if ($article->excerpt)
                                <p class="mt-2 text-xs text-body">{{ $article->excerpt }}</p>
                            @endif
                        </a>
                    @empty
                        <p class="text-sm text-muted">No matching articles found.</p>
                    @endforelse
                </div>
            </section>
        @endif

        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl text-white">Browse Categories</h2>
                <a href="{{ auth()->check() ? route('dashboard.crm.tickets.index') : route('login') }}" class="tag border-accent text-accent">Raise a Support Ticket</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $cat)
                    <a href="{{ route('help.category', $cat->slug) }}" class="admin-card block hover:border-accent">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base text-white">{{ $cat->name }}</h3>
                            <span class="font-mono text-xs text-muted">{{ $cat->articles_count }}</span>
                        </div>
                        @if ($cat->description)
                            <p class="mt-2 text-xs text-body">{{ $cat->description }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid gap-8 lg:grid-cols-3">
            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Featured Articles</h2>
                @forelse ($featured as $article)
                    <a href="{{ route('help.article', $article->slug) }}" class="block text-sm text-body hover:text-accent">
                        {{ $article->title }}
                    </a>
                @empty
                    <p class="text-xs text-muted">No featured articles yet.</p>
                @endforelse
            </section>

            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Popular Articles</h2>
                @forelse ($popular as $article)
                    <a href="{{ route('help.article', $article->slug) }}" class="flex items-center justify-between text-sm text-body hover:text-accent">
                        <span>{{ $article->title }}</span>
                        <span class="font-mono text-xs text-muted">{{ $article->views }}</span>
                    </a>
                @empty
                    <p class="text-xs text-muted">No articles yet.</p>
                @endforelse
            </section>

            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Recently Published</h2>
                @forelse ($latest as $article)
                    <a href="{{ route('help.article', $article->slug) }}" class="block text-sm text-body hover:text-accent">
                        {{ $article->title }}
                    </a>
                @empty
                    <p class="text-xs text-muted">No articles yet.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
