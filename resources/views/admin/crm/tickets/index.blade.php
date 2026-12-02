@extends('layouts.admin')

@section('title', 'Support Tickets')
@section('heading', 'Customer Support Tickets')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.tickets.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <select name="priority" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All priorities</option>
                @foreach ($priorities as $opt)
                    <option value="{{ $opt->value }}" @selected($priority === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.tickets.create') }}" class="tag border-accent text-accent">+ New Ticket</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Company</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Assigned</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.tickets.show', $ticket) }}" class="text-white hover:text-accent">{{ $ticket->subject }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $ticket->ticket_number }}</span>
                            </td>
                            <td class="text-muted">{{ $ticket->company?->name ?? '—' }}</td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</td>
                            <td><span class="badge {{ $ticket->priority->badgeClass() }}">{{ $ticket->priority->label() }}</span></td>
                            <td class="text-muted">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                            <td><span class="badge {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.tickets.show', $ticket) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No support tickets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $tickets->links('partials.pagination') }}
@endsection
