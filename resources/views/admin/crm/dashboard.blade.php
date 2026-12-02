@extends('layouts.admin')

@section('title', 'CRM Overview')
@section('heading', 'CRM Overview')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            @foreach (['7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', 'year' => 'This Year'] as $key => $label)
                <a href="{{ route('admin.crm.dashboard', ['period' => $key]) }}"
                   class="tag {{ $period === $key ? 'border-accent text-accent' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.crm.leads.create') }}" class="tag border-accent text-accent">+ New Lead</a>
            <a href="{{ route('admin.crm.deals.pipeline') }}" class="tag hover:border-accent hover:text-accent">Sales Pipeline</a>
            <a href="{{ route('admin.crm.reports.index') }}" class="tag hover:border-accent hover:text-accent">Reports</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.crm.leads.index') }}" class="admin-card hover:border-accent">
            <span class="block font-display text-3xl text-white">{{ $kpis['total_leads'] }}</span>
            <span class="mt-2 block text-xs tracking-[0.2em] text-muted uppercase">Total Leads ({{ $kpis['new_leads'] }} new)</span>
        </a>
        <a href="{{ route('admin.crm.deals.index') }}" class="admin-card hover:border-accent">
            <span class="block font-display text-3xl text-white">{{ $kpis['active_deals'] }}</span>
            <span class="mt-2 block text-xs tracking-[0.2em] text-muted uppercase">Active Deals · {{ number_format($kpis['pipeline_value'], 2) }}</span>
        </a>
        <a href="{{ route('admin.crm.deals.index', ['status' => 'won']) }}" class="admin-card hover:border-accent">
            <span class="block font-display text-3xl text-white">{{ number_format($kpis['won_revenue'], 2) }}</span>
            <span class="mt-2 block text-xs tracking-[0.2em] text-muted uppercase">Won Revenue ({{ $kpis['conversion_rate'] }}% Conv.)</span>
        </a>
        <a href="{{ route('admin.crm.invoices.index') }}" class="admin-card hover:border-accent">
            <span class="block font-display text-3xl text-white">{{ number_format($kpis['outstanding_invoices'], 2) }}</span>
            <span class="mt-2 block text-xs tracking-[0.2em] text-muted uppercase">Outstanding Invoices</span>
        </a>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.crm.companies.index') }}" class="admin-card">
            <span class="block font-display text-2xl text-white">{{ $kpis['total_companies'] }}</span>
            <span class="mt-1 block text-xs tracking-[0.18em] text-muted uppercase">Companies</span>
        </a>
        <a href="{{ route('admin.crm.contacts.index') }}" class="admin-card">
            <span class="block font-display text-2xl text-white">{{ $kpis['total_contacts'] }}</span>
            <span class="mt-1 block text-xs tracking-[0.18em] text-muted uppercase">Contacts</span>
        </a>
        <a href="{{ route('admin.crm.projects.index') }}" class="admin-card">
            <span class="block font-display text-2xl text-white">{{ $kpis['active_projects'] }}</span>
            <span class="mt-1 block text-xs tracking-[0.18em] text-muted uppercase">Active Projects</span>
        </a>
        <a href="{{ route('admin.crm.tickets.index') }}" class="admin-card">
            <span class="block font-display text-2xl text-white">{{ $kpis['open_tickets'] }}</span>
            <span class="mt-1 block text-xs tracking-[0.18em] text-muted uppercase">Open Support Tickets</span>
        </a>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="admin-card">
            <h2 class="mb-4 text-lg text-white">Sales Conversion Funnel</h2>
            @php $maxFunnel = max(1, $funnel->max('count')); @endphp
            <div class="space-y-3">
                @foreach ($funnel as $row)
                    <div>
                        <div class="mb-1 flex justify-between text-xs text-muted">
                            <span>{{ $row['label'] }}</span>
                            <span class="text-white">{{ $row['count'] }} deals · {{ number_format($row['value'], 2) }}</span>
                        </div>
                        <div class="h-2 w-full rounded bg-ink">
                            <div class="h-2 rounded bg-accent" style="width: {{ round(($row['count'] / $maxFunnel) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="admin-card">
            <h2 class="mb-4 text-lg text-white">Upcoming Activities</h2>
            <ul class="space-y-3">
                @forelse ($upcomingActivities as $activity)
                    <li class="flex items-center justify-between border-b border-line pb-3 last:border-0 last:pb-0">
                        <div>
                            <p class="text-sm text-white">{{ $activity->subject }}</p>
                            <p class="text-xs text-muted">
                                {{ $activity->type->label() }} · {{ $activity->assignee?->name ?? 'Unassigned' }}
                                @if ($activity->due_at)
                                    · Due {{ $activity->due_at->format('d M Y, H:i') }}
                                @endif
                            </p>
                        </div>
                        <form action="{{ route('admin.crm.activities.complete', $activity) }}" method="POST">
                            @csrf
                            <button type="submit" class="tag hover:border-accent hover:text-accent">Done</button>
                        </form>
                    </li>
                @empty
                    <li class="text-sm text-muted">No pending activities.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="admin-card !p-0">
            <div class="flex items-center justify-between px-6 pt-5">
                <h2 class="text-lg text-white">Recent Leads</h2>
                <a href="{{ route('admin.crm.leads.index') }}" class="text-xs tracking-[0.18em] text-accent uppercase">View all</a>
            </div>
            <div class="overflow-x-auto p-6">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Source</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLeads as $lead)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.crm.leads.show', $lead) }}" class="text-white hover:text-accent">{{ $lead->full_name }}</a>
                                    <span class="block text-xs text-muted">{{ $lead->company_name ?: $lead->email }}</span>
                                </td>
                                <td class="text-muted">{{ $lead->source }}</td>
                                <td><span class="badge {{ $lead->status->badgeClass() }}">{{ $lead->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-muted">No leads yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card !p-0">
            <div class="flex items-center justify-between px-6 pt-5">
                <h2 class="text-lg text-white">Recent Deals</h2>
                <a href="{{ route('admin.crm.deals.pipeline') }}" class="text-xs tracking-[0.18em] text-accent uppercase">Pipeline</a>
            </div>
            <div class="overflow-x-auto p-6">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Deal</th>
                            <th>Value</th>
                            <th>Stage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentDeals as $deal)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.crm.deals.show', $deal) }}" class="text-white hover:text-accent">{{ $deal->title }}</a>
                                    <span class="block text-xs text-muted">{{ $deal->company?->name ?? '—' }}</span>
                                </td>
                                <td class="text-white">{{ $deal->currency }} {{ number_format((float) $deal->value, 2) }}</td>
                                <td><span class="badge {{ $deal->stage->badgeClass() }}">{{ $deal->stage->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-muted">No deals yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
