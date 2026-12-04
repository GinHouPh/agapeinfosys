@extends('layouts.admin')

@section('title', 'HelpDesk Overview')
@section('heading', 'HelpDesk Analytics & Overview')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $d => $label)
                <a href="{{ route('admin.helpdesk.dashboard', ['days' => $d, 'team_id' => $teamId, 'agent_id' => $agentId]) }}"
                   class="tag {{ $days === $d ? 'border-accent text-accent' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.helpdesk.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="days" value="{{ $days }}">
            <select name="team_id" class="input !w-auto">
                <option value="">All Teams</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected($teamId === $team->id)>{{ $team->name }}</option>
                @endforeach
            </select>
            <select name="agent_id" class="input !w-auto">
                <option value="">All Agents</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}" @selected($agentId === $agent->id)>{{ $agent->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag border-accent text-accent">Filter</button>
            <a href="{{ route('admin.helpdesk.tickets.create') }}" class="btn">New Ticket<span class="btn__strip"></span></a>
        </form>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Tickets Created</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ $totalTickets }}</p>
            <p class="mt-1 text-xs text-muted">{{ $openTickets }} currently open</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">SLA Fulfilled</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ $slaFulfilledPct }}%</p>
            <p class="mt-1 text-xs text-muted">Across evaluated tickets</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Avg First Response</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ $avgFirstResponseMinutes !== null ? $avgFirstResponseMinutes.'m' : '—' }}</p>
            <p class="mt-1 text-xs text-muted">Minutes to first reply</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Avg Resolution</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ $avgResolutionHours !== null ? $avgResolutionHours.'h' : '—' }}</p>
            <p class="mt-1 text-xs text-muted">Active hours excluding hold</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Avg CSAT Rating</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ $avgRating !== null ? $avgRating.' / 5' : '—' }}</p>
            <p class="mt-1 text-xs text-muted">{{ $ratedCount }} response(s)</p>
        </div>
    </div>

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <section class="admin-card space-y-3">
            <h2 class="text-base text-white">By Status</h2>
            @foreach ($statuses as $st)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-body">{{ $st->label() }}</span>
                    <span class="font-mono text-white">{{ $byStatus[$st->value] ?? 0 }}</span>
                </div>
            @endforeach
        </section>

        <section class="admin-card space-y-3">
            <h2 class="text-base text-white">By Priority</h2>
            @foreach ($priorities as $pr)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-body">{{ $pr->label() }}</span>
                    <span class="font-mono text-white">{{ $byPriority[$pr->value] ?? 0 }}</span>
                </div>
            @endforeach
        </section>

        <section class="admin-card space-y-3">
            <h2 class="text-base text-white">By Team &amp; Type</h2>
            @foreach ($byTeam as $team)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-body">{{ $team->name }}</span>
                    <span class="font-mono text-white">{{ $team->tickets_count }}</span>
                </div>
            @endforeach
            <div class="border-t border-line pt-3 space-y-2">
                @foreach ($byType as $type)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-muted">{{ $type->name }}</span>
                        <span class="font-mono text-body">{{ $type->tickets_count }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="admin-card !p-0">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base text-white">Agent Performance</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Agent</th>
                            <th class="text-right">Assigned</th>
                            <th class="text-right">Resolved</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agentPerformance as $agent)
                            <tr>
                                <td class="text-white">{{ $agent->name }}</td>
                                <td class="text-right font-mono text-body">{{ $agent->total_assigned }}</td>
                                <td class="text-right font-mono text-accent">{{ $agent->resolved_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-muted">No agent ticket activity in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card !p-0">
            <div class="border-b border-line px-5 py-4 flex items-center justify-between">
                <h2 class="text-base text-white">Active SLA Breaches</h2>
                <a href="{{ route('admin.helpdesk.tickets.index', ['agreement_status' => 'failed']) }}" class="text-xs text-accent uppercase">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Subject</th>
                            <th>Assignee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($slaViolations as $ticket)
                            <tr>
                                <td class="font-mono"><a href="{{ route('admin.helpdesk.tickets.show', $ticket) }}" class="text-accent">{{ $ticket->ticket_number }}</a></td>
                                <td class="text-body">{{ \Illuminate\Support\Str::limit($ticket->subject, 45) }}</td>
                                <td class="text-muted">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-muted">No open SLA breaches.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
