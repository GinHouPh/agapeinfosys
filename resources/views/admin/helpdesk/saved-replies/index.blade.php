@extends('layouts.admin')

@section('title', 'Saved Replies')
@section('heading', 'Canned Responses & Saved Replies')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.helpdesk.saved-replies.store') }}" class="admin-card h-fit space-y-3">
            @csrf
            <h2 class="text-base text-white">New Saved Reply</h2>
            <input type="text" name="title" required placeholder="Title *" class="input">
            <select name="scope" class="input">
                @foreach ($scopes as $sc)
                    <option value="{{ $sc->value }}">{{ $sc->label() }}</option>
                @endforeach
            </select>
            <select name="team_id" class="input">
                <option value="">Team (if Team scope)</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}">{{ $team->name }}</option>
                @endforeach
            </select>
            <textarea name="message" rows="5" required placeholder="Supports {{ticket.number}}, {{ticket.subject}}, {{customer.name}}, {{agent.name}}" class="input"></textarea>
            <div class="border-t border-line pt-3 space-y-2">
                <p class="text-xs text-muted uppercase">Automatic Actions on Apply</p>
                <select name="action_status" class="input">
                    <option value="">No status change</option>
                    @foreach (\App\Enums\Crm\CrmTicketStatus::cases() as $st)
                        <option value="{{ $st->value }}">Set Status: {{ $st->label() }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-xs text-muted">
                    <input type="checkbox" name="action_assign_to_me" value="1"> Assign ticket to me
                </label>
            </div>
            <button type="submit" class="btn w-full">Save Reply<span class="btn__strip"></span></button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            @forelse ($savedReplies as $sr)
                <div class="admin-card space-y-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-white">{{ $sr->title }}</h3>
                            <span class="badge badge--on">{{ $sr->scope->label() }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.helpdesk.saved-replies.destroy', $sr) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-muted hover:text-accent">Delete</button>
                        </form>
                    </div>
                    <p class="whitespace-pre-line text-xs text-body">{{ $sr->message }}</p>
                </div>
            @empty
                <div class="admin-card text-center text-muted py-10">No saved replies yet.</div>
            @endforelse
        </div>
    </div>
@endsection
