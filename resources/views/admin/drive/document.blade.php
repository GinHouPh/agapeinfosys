@extends('layouts.admin')

@section('title', $item->name.' — Document Editor')
@section('heading', $item->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ $item->parent ? route('admin.drive.folder', $item->parent) : route('admin.drive.index', ['team' => $item->drive_team_id]) }}" class="tag">← Back to Drive</a>
            <a href="{{ route('admin.drive.share.show', $item) }}" class="tag">Share</a>
            <a href="{{ route('admin.drive.items.download', $item) }}" class="tag">Export</a>
        </div>
        <div class="text-xs text-muted">
            <span id="drive-doc-status">Saved</span> ·
            <span id="drive-doc-words">{{ $document->word_count }}</span> words ·
            Format: <span class="uppercase">{{ $document->format }}</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main Editor --}}
        <div class="lg:col-span-2 admin-card space-y-4">
            <form id="drive-doc-form" method="POST" action="{{ route('admin.drive.documents.update', $item) }}" class="space-y-4">
                @csrf @method('PATCH')
                <input type="text" name="title" value="{{ $item->name }}" @disabled(! $canWrite) class="input w-full text-lg font-medium">

                @if ($document->format === 'html')
                    @if ($canWrite)
                        <div class="flex flex-wrap items-center gap-1.5 border-b border-white/10 pb-2 text-xs">
                            <button type="button" data-doc-cmd="bold" class="tag !py-1 font-bold">B</button>
                            <button type="button" data-doc-cmd="italic" class="tag !py-1 italic">I</button>
                            <button type="button" data-doc-cmd="formatBlock" data-doc-val="H2" class="tag !py-1">H2</button>
                            <button type="button" data-doc-cmd="formatBlock" data-doc-val="H3" class="tag !py-1">H3</button>
                            <button type="button" data-doc-cmd="insertUnorderedList" class="tag !py-1">• List</button>
                            <button type="button" data-doc-cmd="insertOrderedList" class="tag !py-1">1. List</button>
                            <button type="button" data-doc-cmd="formatBlock" data-doc-val="BLOCKQUOTE" class="tag !py-1">Quote</button>
                        </div>
                    @endif
                    <div id="drive-doc-surface"
                         contenteditable="{{ $canWrite ? 'true' : 'false' }}"
                         class="min-h-[420px] rounded border border-white/10 bg-black/20 p-4 text-white focus:outline-none prose prose-invert max-w-none">{!! $document->content !!}</div>
                    <textarea id="drive-doc-hidden" name="content" class="hidden">{{ $document->content }}</textarea>
                @else
                    <textarea id="drive-doc-markdown" name="content" rows="20" @disabled(! $canWrite) class="input w-full font-mono text-sm">{{ $document->content }}</textarea>
                @endif

                @if ($canWrite)
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                        <div class="flex items-center gap-2">
                            <input type="text" name="snapshot_title" placeholder="Checkpoint label (optional)" class="input !w-56 !py-1 text-xs">
                            <label class="flex items-center gap-1.5 text-xs text-muted">
                                <input type="checkbox" name="is_manual_snapshot" value="1">
                                Save version snapshot
                            </label>
                        </div>
                        <button type="submit" class="tag border-accent text-accent">Save Document</button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Sidebar: Revisions & Comments --}}
        <div class="space-y-6">
            {{-- Revisions --}}
            <div class="admin-card space-y-3">
                <h2 class="text-base font-medium text-white">Version History</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @foreach ($document->revisions as $rev)
                        <div class="flex items-center justify-between gap-2 rounded border border-white/10 px-3 py-2 text-xs">
                            <div>
                                <span class="text-white font-medium">v{{ $rev->version_number }}</span>
                                @if ($rev->title)
                                    <span class="text-accent">· {{ $rev->title }}</span>
                                @endif
                                <p class="text-muted">{{ $rev->creator?->name }} · {{ $rev->created_at?->diffForHumans() }}</p>
                            </div>
                            @if ($canWrite)
                                <form method="POST" action="{{ route('admin.drive.documents.restore', [$item, $rev]) }}">
                                    @csrf
                                    <button type="submit" class="text-accent uppercase">Restore</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Comments --}}
            <div class="admin-card space-y-4">
                <h2 class="text-base font-medium text-white">Comments ({{ $item->comments->count() }})</h2>

                @if ($canComment)
                    <form method="POST" action="{{ route('admin.drive.documents.comments.store', $item) }}" class="space-y-2">
                        @csrf
                        <textarea name="body" rows="2" required placeholder="Add a comment or suggestion..." class="input w-full text-sm"></textarea>
                        <button type="submit" class="tag border-accent text-accent text-xs">Post Comment</button>
                    </form>
                @endif

                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @forelse ($item->comments as $comment)
                        <div class="rounded border border-white/10 p-3 text-xs space-y-2 {{ $comment->isResolved() ? 'opacity-60' : '' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-white font-medium">{{ $comment->user?->name }}</span>
                                @if ($canComment)
                                    <form method="POST" action="{{ route('admin.drive.documents.comments.resolve', [$item, $comment]) }}">
                                        @csrf
                                        <button type="submit" class="text-accent uppercase">
                                            {{ $comment->isResolved() ? 'Reopen' : 'Resolve' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <p class="text-muted">{{ $comment->body }}</p>

                            @foreach ($comment->replies as $reply)
                                <div class="ml-3 border-l border-white/10 pl-2.5 text-muted">
                                    <span class="text-white">{{ $reply->user?->name }}:</span> {{ $reply->body }}
                                </div>
                            @endforeach

                            @if ($canComment && ! $comment->isResolved())
                                <form method="POST" action="{{ route('admin.drive.documents.comments.store', $item) }}" class="flex gap-1.5 pt-1">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                    <input type="text" name="body" required placeholder="Reply..." class="input !py-1 text-xs flex-1">
                                    <button type="submit" class="tag text-[10px]">Reply</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-muted">No comments yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const form = document.getElementById('drive-doc-form');
            const surface = document.getElementById('drive-doc-surface');
            const hidden = document.getElementById('drive-doc-hidden');
            const md = document.getElementById('drive-doc-markdown');
            const status = document.getElementById('drive-doc-status');
            const words = document.getElementById('drive-doc-words');
            if (!form) return;

            document.querySelectorAll('[data-doc-cmd]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.execCommand(btn.dataset.docCmd, false, btn.dataset.docVal || null);
                    if (surface && hidden) hidden.value = surface.innerHTML;
                });
            });

            const syncContent = () => {
                if (surface && hidden) hidden.value = surface.innerHTML;
            };

            form.addEventListener('submit', syncContent);

            let timer = null;
            const scheduleAutosave = () => {
                syncContent();
                if (status) status.textContent = 'Unsaved changes...';
                clearTimeout(timer);
                timer = setTimeout(async () => {
                    const body = new FormData(form);
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body,
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (status) status.textContent = `Saved at ${data.saved_at}`;
                        if (words && data.word_count !== undefined) words.textContent = data.word_count;
                    }
                }, 1200);
            };

            if (surface && surface.getAttribute('contenteditable') === 'true') {
                surface.addEventListener('input', scheduleAutosave);
            }
            if (md && !md.disabled) {
                md.addEventListener('input', scheduleAutosave);
            }
        })();
    </script>
@endsection
