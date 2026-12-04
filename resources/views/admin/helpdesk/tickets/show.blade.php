@extends('layouts.admin')

@section('title', $ticket->ticket_number)
@section('heading', "{$ticket->ticket_number} — {$ticket->subject}")

@section('content')
    @if ($ticket->is_merged && $ticket->mergedWith)
        <div class="admin-card mb-6 border-accent/50 text-sm text-body">
            This ticket was merged into
            <a href="{{ route('admin.helpdesk.tickets.show', $ticket->mergedWith) }}" class="text-accent underline">{{ $ticket->mergedWith->ticket_number }}</a>.
        </div>
    @endif

    @if ($ticket->splitFrom)
        <div class="admin-card mb-6 text-sm text-body">
            Split from
            <a href="{{ route('admin.helpdesk.tickets.show', $ticket->splitFrom) }}" class="text-accent underline">{{ $ticket->splitFrom->ticket_number }}</a>.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted uppercase">
                    <span>Initial Request · {{ $ticket->created_at->format('d M Y, H:i') }} · {{ $ticket->source?->label() ?? 'Portal' }}</span>
                    @if ($ticket->raised_by)
                        <span>From: {{ $ticket->raised_by }}</span>
                    @endif
                </div>
                <p class="whitespace-pre-line text-sm text-body">{{ $ticket->description }}</p>
                @if (! empty($ticket->custom_fields))
                    <div class="border-t border-line pt-3 grid gap-2 sm:grid-cols-2 text-xs">
                        @foreach ($ticket->custom_fields as $k => $v)
                            <div><span class="text-muted uppercase">{{ str_replace('_', ' ', $k) }}:</span> <span class="text-white">{{ is_array($v) ? implode(', ', $v) : $v }}</span></div>
                        @endforeach
                    </div>
                @endif
            </section>

            @php
                $pinnedReplies = $ticket->replies->where('is_pinned', true);
            @endphp
            @if ($pinnedReplies->isNotEmpty())
                <section class="admin-card border-accent/40 space-y-2">
                    <h2 class="text-xs text-accent uppercase">Pinned Comments</h2>
                    @foreach ($pinnedReplies as $pinned)
                        <div class="text-sm text-body">
                            <span class="text-white font-medium">{{ $pinned->user?->name ?? 'Agent' }}:</span>
                            <span>{{ $pinned->body }}</span>
                        </div>
                    @endforeach
                </section>
            @endif

            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Conversation &amp; Activity</h2>
                <div class="space-y-3">
                    @forelse ($ticket->replies as $reply)
                        <div class="rounded border {{ $reply->is_internal ? 'border-accent/40 bg-ink/80' : 'border-line bg-ink' }} p-4 text-sm space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                                <span>
                                    <strong class="text-white">{{ $reply->user?->name ?? 'System' }}</strong>
                                    @if ($reply->reply_type === 'system')
                                        <span class="badge badge--off ml-1">System</span>
                                    @elseif ($reply->is_internal)
                                        <span class="badge badge--warn ml-1">Internal Note</span>
                                    @endif
                                </span>
                                <div class="flex items-center gap-2">
                                    <span>{{ $reply->created_at->format('d M Y, H:i') }}</span>
                                    <form method="POST" action="{{ route('admin.helpdesk.tickets.replies.pin', [$ticket, $reply]) }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] uppercase {{ $reply->is_pinned ? 'text-accent' : 'text-muted hover:text-white' }}">
                                            {{ $reply->is_pinned ? 'Unpin' : 'Pin' }}
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <p class="whitespace-pre-line text-body">{{ $reply->body }}</p>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-line/50">
                                <div class="flex flex-wrap items-center gap-1">
                                    @php
                                        $grouped = $reply->reactions->groupBy('emoji');
                                    @endphp
                                    @foreach ($presetEmojis as $emoji)
                                        @php $count = $grouped->get($emoji)?->count() ?? 0; @endphp
                                        <form method="POST" action="{{ route('admin.helpdesk.tickets.replies.react', [$ticket, $reply]) }}">
                                            @csrf
                                            <input type="hidden" name="emoji" value="{{ $emoji }}">
                                            <button type="submit" class="rounded border px-1.5 py-0.5 text-xs {{ $count > 0 ? 'border-accent/60 text-white' : 'border-line text-muted hover:border-white/40' }}">
                                                {{ $emoji }}@if($count > 0) <span class="ml-0.5 font-mono">{{ $count }}</span>@endif
                                            </button>
                                        </form>
                                    @endforeach
                                </div>

                                <form method="POST" action="{{ route('admin.helpdesk.tickets.split', [$ticket, $reply]) }}" class="flex items-center gap-1">
                                    @csrf
                                    <input type="text" name="subject" required placeholder="Split to new ticket subject…" class="input !py-1 !text-xs !w-48">
                                    <button type="submit" class="tag !py-1 text-[11px]">Split</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No replies yet.</p>
                    @endforelse
                </div>

                <form action="{{ route('admin.helpdesk.tickets.reply', $ticket) }}" method="POST" class="space-y-3 border-t border-line pt-4">
                    @csrf
                    @if ($savedReplies->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="text-xs text-muted uppercase">Saved Reply:</label>
                            <select name="saved_reply_id" id="saved-reply-select" class="input !w-auto !py-1.5 text-xs" onchange="insertSavedReply(this)">
                                <option value="">Choose a template…</option>
                                @foreach ($savedReplies as $sr)
                                    <option value="{{ $sr->id }}" data-message="{{ strtr($sr->message, [
                                        '{{ticket.number}}' => $ticket->ticket_number,
                                        '{{ticket.subject}}' => $ticket->subject,
                                        '{{customer.name}}' => $ticket->contact?->full_name ?? $ticket->user?->name ?? 'Customer',
                                        '{{agent.name}}' => auth()->user()->name,
                                    ]) }}">{{ $sr->title }} ({{ $sr->scope->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <textarea name="body" id="reply-body" rows="4" required placeholder="Write a reply or internal note…" class="input"></textarea>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="is_internal" value="1"> Internal note (hidden from customer)
                        </label>
                        <button type="submit" class="btn">Post Reply<span class="btn__strip"></span></button>
                    </div>
                </form>
            </section>

            @if ($ticket->statusLogs->isNotEmpty())
                <section class="admin-card space-y-2">
                    <h2 class="text-sm text-white uppercase">Status Timeline</h2>
                    @foreach ($ticket->statusLogs as $log)
                        <div class="flex items-center justify-between text-xs text-muted">
                            <span>{{ $log->from_status ?? 'created' }} → <strong class="text-white">{{ $log->to_status }}</strong></span>
                            <span>{{ $log->changed_at?->format('d M Y, H:i') }}</span>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>

        <div class="space-y-6">
            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">SLA &amp; Metrics</h2>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-muted">Policy</span>
                    <span class="text-white">{{ $ticket->slaPolicy?->name ?? 'None' }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-muted">Agreement</span>
                    @if ($ticket->agreement_status)
                        <span class="badge {{ $ticket->agreement_status->badgeClass() }}">{{ $ticket->agreement_status->label() }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-muted">First Response By</span>
                    <span class="font-mono text-body">{{ $ticket->response_by?->format('d M, H:i') ?? '—' }}</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-muted">Resolution By</span>
                    <span class="font-mono text-body">{{ $ticket->resolution_by?->format('d M, H:i') ?? '—' }}</span>
                </div>
                @if ($ticket->total_hold_seconds > 0)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-muted">Total Hold Time</span>
                        <span class="font-mono text-body">{{ round($ticket->total_hold_seconds / 60) }}m</span>
                    </div>
                @endif
            </section>

            @if ($ticket->feedback_rating !== null)
                <section class="admin-card space-y-2">
                    <h2 class="text-sm text-white uppercase">Customer Feedback</h2>
                    <p class="font-mono text-lg text-accent">{{ str_repeat('★', $ticket->feedback_rating) }}{{ str_repeat('☆', 5 - $ticket->feedback_rating) }}</p>
                    @if ($ticket->feedback_option)
                        <p class="text-xs text-white">{{ $ticket->feedback_option }}</p>
                    @endif
                    @if ($ticket->feedback_comment)
                        <p class="text-xs text-body">{{ $ticket->feedback_comment }}</p>
                    @endif
                </section>
            @endif

            <section class="admin-card space-y-4">
                <h2 class="text-sm text-white uppercase">Ticket Controls</h2>
                <form action="{{ route('admin.helpdesk.tickets.update', $ticket) }}" method="POST" class="space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Status</label>
                        <select name="status" class="input">
                            @foreach ($statuses as $opt)
                                <option value="{{ $opt->value }}" @selected($ticket->status === $opt)>{{ $opt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Priority</label>
                        <select name="priority" class="input">
                            @foreach ($priorities as $opt)
                                <option value="{{ $opt->value }}" @selected($ticket->priority === $opt)>{{ $opt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Type</label>
                        <select name="ticket_type_id" class="input">
                            <option value="">None</option>
                            @foreach ($ticketTypes as $type)
                                <option value="{{ $type->id }}" @selected($ticket->ticket_type_id === $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Team</label>
                        <select name="team_id" class="input">
                            <option value="">Unassigned Team</option>
                            @foreach ($teams as $team)
                                <option value="{{ $team->id }}" @selected($ticket->team_id === $team->id)>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Assigned Agent</label>
                        <select name="assigned_to" class="input">
                            <option value="">Unassigned</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected($ticket->assigned_to === $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Tags</label>
                        <input type="text" name="tags" value="{{ implode(', ', $ticket->tags ?? []) }}" class="input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Resolution Details</label>
                        <textarea name="resolution_details" rows="2" class="input">{{ $ticket->resolution_details }}</textarea>
                    </div>
                    <button type="submit" class="btn w-full">Update Ticket<span class="btn__strip"></span></button>
                </form>
            </section>

            @if ($mergeCandidates->isNotEmpty() && ! $ticket->is_merged)
                <section class="admin-card space-y-3">
                    <h2 class="text-sm text-white uppercase">Merge Ticket</h2>
                    <form method="POST" action="{{ route('admin.helpdesk.tickets.merge', $ticket) }}" class="space-y-2">
                        @csrf
                        <select name="target_ticket_id" class="input text-xs" required>
                            <option value="">Select target ticket…</option>
                            @foreach ($mergeCandidates as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->ticket_number }} — {{ \Illuminate\Support\Str::limit($candidate->subject, 35) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="tag w-full justify-center">Merge Into Selected</button>
                    </form>
                </section>
            @endif

            @if ($similarTickets->isNotEmpty())
                <section class="admin-card space-y-2">
                    <h2 class="text-sm text-white uppercase">Recent Customer Tickets</h2>
                    @foreach ($similarTickets as $sim)
                        <a href="{{ route('admin.helpdesk.tickets.show', $sim) }}" class="block text-xs text-body hover:text-accent">
                            <span class="font-mono text-white">{{ $sim->ticket_number }}</span> — {{ \Illuminate\Support\Str::limit($sim->subject, 38) }}
                        </a>
                    @endforeach
                </section>
            @endif
        </div>
    </div>

    <script>
        function insertSavedReply(select) {
            const option = select.options[select.selectedIndex];
            const msg = option?.getAttribute('data-message');
            if (msg) {
                document.getElementById('reply-body').value = msg;
            }
        }
    </script>
@endsection
