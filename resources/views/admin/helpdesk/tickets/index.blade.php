@extends('layouts.admin')

@section('title', 'HelpDesk Tickets')
@section('heading', 'HelpDesk Ticket Queue')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.helpdesk.tickets.index') }}" class="tag {{ $activeView === null && ! $filters['open_only'] ? 'border-accent text-accent' : '' }}">All Tickets</a>
            <a href="{{ route('admin.helpdesk.tickets.index', ['assigned_to' => 'me']) }}" class="tag {{ $filters['assigned_to'] === 'me' ? 'border-accent text-accent' : '' }}">Assigned to Me</a>
            <a href="{{ route('admin.helpdesk.tickets.index', ['assigned_to' => 'unassigned']) }}" class="tag {{ $filters['assigned_to'] === 'unassigned' ? 'border-accent text-accent' : '' }}">Unassigned</a>
            @foreach ($views as $view)
                <a href="{{ route('admin.helpdesk.tickets.index', ['view' => $view->slug]) }}" class="tag {{ $activeView?->id === $view->id ? 'border-accent text-accent' : '' }}">
                    {{ $view->label }}
                </a>
            @endforeach
        </div>
        <a href="{{ route('admin.helpdesk.tickets.create') }}" class="btn">New Ticket<span class="btn__strip"></span></a>
    </div>

    <form method="GET" action="{{ route('admin.helpdesk.tickets.index') }}" class="admin-card mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search #, subject, email…" class="input">
        <select name="status" class="input">
            <option value="">All Statuses</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <select name="priority" class="input">
            <option value="">All Priorities</option>
            @foreach ($priorities as $pr)
                <option value="{{ $pr->value }}" @selected($filters['priority'] === $pr->value)>{{ $pr->label() }}</option>
            @endforeach
        </select>
        <select name="team_id" class="input">
            <option value="">All Teams</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" @selected((int) $filters['team_id'] === $team->id)>{{ $team->name }}</option>
            @endforeach
        </select>
        <select name="agreement_status" class="input">
            <option value="">All SLA States</option>
            @foreach ($agreements as $ag)
                <option value="{{ $ag->value }}" @selected($filters['agreement_status'] === $ag->value)>{{ $ag->label() }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="tag border-accent text-accent grow justify-center">Apply</button>
            <a href="{{ route('admin.helpdesk.tickets.index') }}" class="tag">Reset</a>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.helpdesk.tickets.bulk') }}" id="bulk-ticket-form">
        @csrf
        <div class="admin-card mb-4 flex flex-wrap items-center gap-3 text-xs">
            <span class="text-muted uppercase">Bulk Action:</span>
            <select name="action" class="input !w-auto !py-1.5" required>
                <option value="assign">Assign Agent</option>
                <option value="status">Change Status</option>
                <option value="priority">Change Priority</option>
                <option value="team">Move to Team</option>
            </select>
            <select name="assigned_to" class="input !w-auto !py-1.5">
                <option value="">Agent…</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                @endforeach
            </select>
            <select name="status" class="input !w-auto !py-1.5">
                <option value="">Status…</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
            <select name="priority" class="input !w-auto !py-1.5">
                <option value="">Priority…</option>
                @foreach ($priorities as $pr)
                    <option value="{{ $pr->value }}">{{ $pr->label() }}</option>
                @endforeach
            </select>
            <select name="team_id" class="input !w-auto !py-1.5">
                <option value="">Team…</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}">{{ $team->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag border-accent text-accent">Run on Selected</button>
        </div>

        <div class="admin-card !p-0">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="w-8"><input type="checkbox" onclick="document.querySelectorAll('.tkt-cb').forEach(c => c.checked = this.checked)"></th>
                            <th>Ticket</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>SLA</th>
                            <th>Team / Assignee</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr>
                                <td><input type="checkbox" name="ticket_ids[]" value="{{ $ticket->id }}" class="tkt-cb"></td>
                                <td class="font-mono text-white">
                                    <a href="{{ route('admin.helpdesk.tickets.show', $ticket) }}" class="hover:text-accent">{{ $ticket->ticket_number }}</a>
                                    @if ($ticket->is_merged)
                                        <span class="block text-[10px] text-muted">Merged</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.helpdesk.tickets.show', $ticket) }}" class="text-body hover:text-white">{{ $ticket->subject }}</a>
                                    <span class="block text-xs text-muted">{{ $ticket->company?->name ?? $ticket->raised_by ?? 'Portal' }}</span>
                                </td>
                                <td><span class="badge {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                                <td><span class="badge {{ $ticket->priority->badgeClass() }}">{{ $ticket->priority->label() }}</span></td>
                                <td>
                                    @if ($ticket->agreement_status)
                                        <span class="badge {{ $ticket->agreement_status->badgeClass() }}">{{ $ticket->agreement_status->label() }}</span>
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-xs text-muted">
                                    <span class="block text-body">{{ $ticket->assignee?->name ?? 'Unassigned' }}</span>
                                    <span>{{ $ticket->team?->name ?? 'No team' }}</span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.helpdesk.tickets.show', $ticket) }}" class="text-xs text-accent uppercase">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-10 text-center text-muted">No tickets match the current filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <div class="mt-4">{{ $tickets->links('partials.pagination') }}</div>

    <form method="POST" action="{{ route('admin.helpdesk.tickets.views.store') }}" class="admin-card mt-6 flex flex-wrap items-center gap-3">
        @csrf
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <input type="hidden" name="priority" value="{{ $filters['priority'] }}">
        <input type="hidden" name="agreement_status" value="{{ $filters['agreement_status'] }}">
        <input type="hidden" name="team_id" value="{{ $filters['team_id'] }}">
        <span class="text-xs text-muted uppercase">Save Current Filter as View:</span>
        <input type="text" name="label" required placeholder="View name (e.g. Urgent Bugs)" class="input !w-auto">
        <label class="flex items-center gap-2 text-xs text-muted">
            <input type="checkbox" name="is_public" value="1"> Public for all agents
        </label>
        <button type="submit" class="tag border-accent text-accent">Save View</button>
    </form>
@endsection
