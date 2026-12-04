@extends('layouts.app')

@section('title', $ticket->ticket_number)

@section('content')
    @include('dashboard.partials.nav', [
        'title' => "{$ticket->ticket_number} — {$ticket->subject}",
        'lead' => "Status: {$ticket->status->label()} · Priority: {$ticket->priority->label()}",
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card space-y-3">
                <p class="text-xs text-muted uppercase">Submitted {{ $ticket->created_at->format('d M Y, H:i') }}</p>
                <p class="whitespace-pre-line text-sm text-body">{{ $ticket->description }}</p>
            </section>

            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Conversation</h2>
                <div class="space-y-3">
                    @forelse ($ticket->replies as $reply)
                        <div class="rounded border border-line bg-ink p-3 text-sm">
                            <div class="mb-1 flex justify-between text-xs text-muted">
                                <span>{{ $reply->user?->name ?? 'Support' }}</span>
                                <span>{{ $reply->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="whitespace-pre-line text-body">{{ $reply->body }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No replies yet.</p>
                    @endforelse
                </div>

                @if ($ticket->status !== \App\Enums\Crm\CrmTicketStatus::Closed)
                    <form action="{{ route('dashboard.crm.tickets.reply', $ticket) }}" method="POST" class="space-y-3 border-t border-line pt-4">
                        @csrf
                        <textarea name="body" rows="3" required placeholder="Write a reply…" class="input"></textarea>
                        <button type="submit" class="btn">Send Reply<span class="btn__strip"></span></button>
                    </form>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="admin-card space-y-3">
                <h2 class="text-sm text-white uppercase">Ticket Details</h2>
                <div class="flex justify-between text-xs">
                    <span class="text-muted">Assigned Agent</span>
                    <span class="text-white">{{ $ticket->assignee?->name ?? 'Pending Assignment' }}</span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-muted">Team</span>
                    <span class="text-white">{{ $ticket->team?->name ?? 'General Support' }}</span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-muted">SLA Status</span>
                    @if ($ticket->agreement_status)
                        <span class="badge {{ $ticket->agreement_status->badgeClass() }}">{{ $ticket->agreement_status->label() }}</span>
                    @endif
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-muted">Resolution Target</span>
                    <span class="font-mono text-body">{{ $ticket->resolution_by?->format('d M Y, H:i') ?? '—' }}</span>
                </div>
            </section>

            @if ($ticket->status !== \App\Enums\Crm\CrmTicketStatus::Closed)
                <form method="POST" action="{{ route('dashboard.crm.tickets.close', $ticket) }}" class="admin-card space-y-3">
                    @csrf
                    <h2 class="text-sm text-white uppercase">Close Ticket &amp; Rate Support</h2>
                    @error('rating')
                        <p class="text-xs text-accent">{{ $message }}</p>
                    @enderror
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">
                            Rating (1–5) {{ $isFeedbackMandatory && $hasAgentReplied ? '*' : '(optional)' }}
                        </label>
                        <select name="rating" class="input" @required($isFeedbackMandatory && $hasAgentReplied)>
                            <option value="">Select rating…</option>
                            <option value="5">5 — Excellent</option>
                            <option value="4">4 — Good</option>
                            <option value="3">3 — Okay</option>
                            <option value="2">2 — Needs Improvement</option>
                            <option value="1">1 — Poor</option>
                        </select>
                    </div>
                    <textarea name="comment" rows="2" placeholder="Optional feedback…" class="input"></textarea>
                    <button type="submit" class="tag border-accent text-accent w-full justify-center">Close Ticket</button>
                </form>
            @elseif ($ticket->feedback_rating !== null)
                <section class="admin-card space-y-2">
                    <h2 class="text-sm text-white uppercase">Your Rating</h2>
                    <p class="font-mono text-lg text-accent">{{ str_repeat('★', $ticket->feedback_rating) }}{{ str_repeat('☆', 5 - $ticket->feedback_rating) }}</p>
                </section>
            @endif
        </aside>
    </div>
    </div>
@endsection
