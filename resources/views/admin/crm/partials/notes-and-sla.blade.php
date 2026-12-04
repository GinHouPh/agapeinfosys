@props(['subject', 'kind', 'showStatusHistory' => false])

<section class="admin-card space-y-4">
    <h2 class="text-lg text-white">Pinned Notes & Internal Notes</h2>
    <form action="{{ route('admin.crm.notes.store') }}" method="POST" class="space-y-3">
        @csrf
        <input type="hidden" name="subject_kind" value="{{ $kind }}">
        <input type="hidden" name="subject_id" value="{{ $subject->id }}">
        <div class="grid gap-3 sm:grid-cols-3">
            <input type="text" name="title" required placeholder="Note title…" class="input sm:col-span-2">
            <label class="tag flex items-center justify-center gap-2">
                <input type="checkbox" name="is_pinned" value="1"> Pin to top
            </label>
        </div>
        <textarea name="content" rows="2" placeholder="Write detailed note…" class="input"></textarea>
        <button type="submit" class="tag border-accent text-accent">+ Add Note</button>
    </form>

    <ul class="space-y-3 pt-2">
        @forelse ($subject->crmNotes as $note)
            <li class="rounded border {{ $note->is_pinned ? 'border-accent/60 bg-ink' : 'border-line bg-ink/50' }} p-3 text-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-medium text-white">{{ $note->title }}</span>
                        @if ($note->is_pinned)
                            <span class="ml-2 tag !py-0.5 text-[10px] border-accent text-accent">Pinned</span>
                        @endif
                        <span class="block text-xs text-muted">{{ $note->creator?->name ?? 'System' }} · {{ $note->created_at->format('d M Y, H:i') }}</span>
                    </div>
                    <div class="flex gap-2">
                        <form action="{{ route('admin.crm.notes.pin', $note) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs text-accent uppercase">{{ $note->is_pinned ? 'Unpin' : 'Pin' }}</button>
                        </form>
                        <form action="{{ route('admin.crm.notes.destroy', $note) }}" method="POST" onsubmit="return confirm('Delete note?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-muted uppercase hover:text-accent">Delete</button>
                        </form>
                    </div>
                </div>
                @if ($note->content)
                    <p class="mt-2 whitespace-pre-line text-xs text-body">{{ $note->content }}</p>
                @endif
            </li>
        @empty
            <li class="text-sm text-muted">No notes yet.</li>
        @endforelse
    </ul>
</section>

@if ($showStatusHistory && method_exists($subject, 'statusLogs'))
    <section class="admin-card space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-lg text-white">Status & Stage History</h2>
            @php $sla = $subject->slaHealth(); @endphp
            @if ($sla !== 'none')
                <span class="badge {{ in_array($sla, ['met', 'on_track']) ? 'badge--on' : 'badge--off' }}">
                    SLA: {{ ucfirst(str_replace('_', ' ', $sla)) }}
                </span>
            @endif
        </div>
        <ul class="space-y-2 text-xs">
            @forelse ($subject->statusLogs as $log)
                <li class="flex items-center justify-between border-b border-line pb-2 last:border-0">
                    <div>
                        <span class="text-white">{{ $log->from_status ? "{$log->from_status} → {$log->to_status}" : "Created as {$log->to_status}" }}</span>
                        <span class="block text-muted">{{ $log->changer?->name ?? 'System' }} · {{ $log->changed_at->format('d M Y, H:i') }}</span>
                    </div>
                    <span class="tag">{{ $log->formattedDuration() }}</span>
                </li>
            @empty
                <li class="text-muted">No status changes recorded yet.</li>
            @endforelse
        </ul>
    </section>
@endif
