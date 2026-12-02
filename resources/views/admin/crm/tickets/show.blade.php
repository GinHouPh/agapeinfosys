@extends('layouts.admin')

@section('title', $ticket->ticket_number)
@section('heading', "{$ticket->ticket_number} — {$ticket->subject}")

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card space-y-3">
                <p class="text-xs text-muted uppercase">Initial Request · {{ $ticket->created_at->format('d M Y, H:i') }}</p>
                <p class="whitespace-pre-line text-sm text-body">{{ $ticket->description }}</p>
            </section>

            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Conversation</h2>
                <div class="space-y-3">
                    @forelse ($ticket->replies as $reply)
                        <div class="rounded border {{ $reply->is_internal ? 'border-accent/40 bg-ink/80' : 'border-line bg-ink' }} p-3 text-sm">
                            <div class="mb-1 flex justify-between text-xs text-muted">
                                <span>{{ $reply->user?->name ?? 'System' }} {{ $reply->is_internal ? '(Internal Note)' : '' }}</span>
                                <span>{{ $reply->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="whitespace-pre-line text-body">{{ $reply->body }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No replies yet.</p>
                    @endforelse
                </div>

                <form action="{{ route('admin.crm.tickets.reply', $ticket) }}" method="POST" class="space-y-3 border-t border-line pt-4">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Write a reply or internal note…" class="input"></textarea>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="is_internal" value="1"> Internal note (hidden from client)
                        </label>
                        <button type="submit" class="tag border-accent text-accent">Post Reply</button>
                    </div>
                </form>
            </section>
        </div>

        <section class="admin-card h-fit space-y-4">
            <h2 class="text-lg text-white">Ticket Controls</h2>
            <form action="{{ route('admin.crm.tickets.update', $ticket) }}" method="POST" class="space-y-3">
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
                    <label class="mb-1 block text-xs text-muted uppercase">Assigned Agent</label>
                    <select name="assigned_to" class="input">
                        <option value="">Unassigned</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected($ticket->assigned_to == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn w-full">Update Ticket<span class="btn__strip"></span></button>
            </form>
        </section>
    </div>
@endsection
