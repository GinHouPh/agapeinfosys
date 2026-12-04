@extends('layouts.app')

@section('title', $item->name.' — Shared Drive Item')

@section('content')
    <div class="max-w-4xl mx-auto px-4 py-12 space-y-6">
        <div class="rounded-xl border border-white/10 bg-white/5 p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="tag text-[10px] uppercase mb-2 inline-block">{{ $item->type->label() }}</span>
                <h1 class="text-2xl font-semibold text-white">{{ $item->name }}</h1>
                <p class="text-sm text-muted mt-1">{{ $item->formattedSize() }} · Shared via Agape Drive</p>
            </div>
            @if ($link->access_level->allowsDownload() && ! $item->isLink())
                <a href="{{ route('drive.public.download', $link->token) }}" class="tag border-accent text-accent">
                    Download{{ $item->isFolder() ? ' ZIP' : '' }}
                </a>
            @endif
        </div>

        @if ($item->isFolder())
            <div class="rounded-xl border border-white/10 bg-white/5 overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-white/10 text-xs uppercase text-muted">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Size</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($item->children as $child)
                            <tr class="border-b border-white/5">
                                <td class="px-4 py-3 text-white">{{ $child->name }}</td>
                                <td class="px-4 py-3 text-muted">{{ $child->formattedSize() }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($link->access_level->allowsDownload() && ! $child->isLink())
                                        <a href="{{ route('drive.public.download', [$link->token, $child]) }}" class="text-xs text-accent uppercase">Download</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-muted">This shared folder is empty.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($item->isDocument() && $item->document)
            <div class="rounded-xl border border-white/10 bg-white/5 p-6 prose prose-invert max-w-none">
                {!! $item->document->content !!}
            </div>
        @elseif ($item->isLink())
            <div class="rounded-xl border border-white/10 bg-white/5 p-6">
                <a href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer" class="text-accent underline">
                    Open External Link: {{ $item->external_url }} ↗
                </a>
            </div>
        @else
            <div class="rounded-xl border border-white/10 bg-white/5 p-6 text-sm text-muted">
                Ready for download ({{ $item->mime_type ?? 'file' }}).
            </div>
        @endif
    </div>
@endsection
