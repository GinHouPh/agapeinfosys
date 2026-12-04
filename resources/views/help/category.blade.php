@extends('layouts.app')

@section('title', $category->name)

@section('content')
    <section class="pt-40 pb-10">
        <div class="shell">
            <a href="{{ route('help.index') }}" class="text-xs text-accent uppercase">← Help Center</a>
            <h1 class="mt-3 !text-4xl">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="mt-3 max-w-2xl text-body">{{ $category->description }}</p>
            @endif
        </div>
    </section>

    <div class="shell pb-24 space-y-8">
        @if ($category->children->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($category->children as $child)
                    <a href="{{ route('help.category', $child->slug) }}" class="admin-card block hover:border-accent">
                        <h2 class="text-base text-white">{{ $child->name }}</h2>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="space-y-3">
            @forelse ($articles as $article)
                <a href="{{ route('help.article', $article->slug) }}" class="admin-card block hover:border-accent">
                    <h2 class="text-lg text-white">{{ $article->title }}</h2>
                    @if ($article->excerpt)
                        <p class="mt-1 text-sm text-body">{{ $article->excerpt }}</p>
                    @endif
                </a>
            @empty
                <div class="admin-card text-center text-muted py-10">No published articles in this category yet.</div>
            @endforelse
        </div>

        {{ $articles->links('partials.pagination') }}
    </div>
@endsection
