@extends('layouts.app')

@section('title', $ticket->ticket_number)

@section('content')
    @include('dashboard.partials.nav', [
        'title' => $ticket->ticket_number.' — '.$ticket->subject,
        'lead' => 'Status: '.$ticket->status->label().' · Priority: '.$ticket->priority->label(),
    ])

    <div class="admin-card space-y-6">
        <div class="border-b border-line pb-4">
            <p class="text-xs text-muted uppercase">Submitted {{ $ticket->created_at->format('d M Y, H:i') }}</p>
            <p class="mt-2 whitespace-pre-line text-sm text-body">{{ $ticket->description }}</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg text-white">Conversation</h2>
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

        <form action="{{ route('dashboard.crm.tickets.reply', $ticket) }}" method="POST" class="space-y-3 border-t border-line pt-4">
            @csrf
            <textarea name="body" rows="3" required placeholder="Write a reply…" class="input"></textarea>
            <button type="submit" class="btn">Send Reply<span class="btn__strip"></span></button>
        </form>
    </div>
    </div>
@endsection
