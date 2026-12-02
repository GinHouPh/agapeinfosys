@extends('layouts.admin')

@section('title', 'CRM Communications')
@section('heading', 'Communication Center')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.crm.communications.index') }}" class="tag {{ $channel === '' ? 'border-accent text-accent' : '' }}">All</a>
            @foreach (['email', 'call', 'whatsapp', 'meeting'] as $opt)
                <a href="{{ route('admin.crm.communications.index', ['channel' => $opt]) }}" class="tag {{ $channel === $opt ? 'border-accent text-accent' : '' }}">{{ ucfirst($opt) }}</a>
            @endforeach
        </div>
        <a href="{{ route('admin.crm.email-templates.index') }}" class="tag border-accent text-accent">Email Templates</a>
    </div>

    <form action="{{ route('admin.crm.communications.store') }}" method="POST" class="admin-card mb-6 space-y-4">
        @csrf
        <h2 class="text-lg text-white">Log or Send Communication</h2>
        <div class="grid gap-3 sm:grid-cols-4">
            <select name="channel" class="input">
                <option value="email">Email</option>
                <option value="call">Call</option>
                <option value="whatsapp">WhatsApp</option>
                <option value="meeting">Meeting</option>
            </select>
            <select name="direction" class="input">
                <option value="outbound">Outbound</option>
                <option value="inbound">Inbound</option>
            </select>
            <input type="email" name="recipient_email" placeholder="Recipient Email" class="input">
            <input type="text" name="subject" placeholder="Subject" class="input">
        </div>
        <textarea name="body" rows="3" required placeholder="Message or call summary…" class="input"></textarea>
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="send_email_now" value="1"> Send actual email now (when channel is Email)
            </label>
            <button type="submit" class="tag border-accent text-accent">Save & Log</button>
        </div>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Channel</th>
                        <th>Recipient</th>
                        <th>Subject / Summary</th>
                        <th>By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($communications as $comm)
                        <tr>
                            <td><span class="tag">{{ ucfirst($comm->channel) }} ({{ $comm->direction }})</span></td>
                            <td class="text-muted">{{ $comm->recipient_email ?: ($comm->recipient_phone ?: '—') }}</td>
                            <td class="text-body">
                                <span class="block text-white">{{ $comm->subject ?: '—' }}</span>
                                <span class="block text-xs text-muted">{{ \Illuminate\Support\Str::limit($comm->body, 90) }}</span>
                            </td>
                            <td class="text-muted">{{ $comm->sender?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $comm->sent_at?->format('d M Y, H:i') ?? $comm->created_at->format('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-muted">No communications logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $communications->links('partials.pagination') }}
@endsection
