@extends('layouts.app')

@section('title', 'Support Tickets')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'Support Tickets',
        'lead' => 'Submit a support request or track existing tickets with our engineering team.',
    ])

    <form action="{{ route('dashboard.crm.tickets.store') }}" method="POST" class="admin-card mb-8 space-y-4">
        @csrf
        <h2 class="text-lg text-white">Open a New Support Ticket</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <input type="text" name="subject" required placeholder="Subject *" class="input sm:col-span-1">
            <select name="category" class="input">
                <option value="website_issues">Website Issue</option>
                <option value="application_issues">Application Issue</option>
                <option value="server_issues">Server / Hosting</option>
                <option value="cloud_services">Cloud Services</option>
                <option value="general_inquiry">General Inquiry</option>
            </select>
            <select name="priority" class="input">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
        </div>
        <textarea name="description" rows="3" required placeholder="Describe the issue or request…" class="input"></textarea>
        <button type="submit" class="btn">Submit Ticket<span class="btn__strip"></span></button>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td class="font-mono text-white">{{ $ticket->ticket_number }}</td>
                            <td class="text-body">{{ $ticket->subject }}</td>
                            <td><span class="badge {{ $ticket->priority->badgeClass() }}">{{ $ticket->priority->label() }}</span></td>
                            <td><span class="badge {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('dashboard.crm.tickets.show', $ticket) }}" class="text-xs text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-muted">No support tickets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $tickets->links('partials.pagination') }}
    </div>
@endsection
