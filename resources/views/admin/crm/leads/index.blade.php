@extends('layouts.admin')

@section('title', 'CRM Leads')
@section('heading', 'CRM Leads')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['total'] }}</span><span class="text-xs text-muted uppercase">Total Leads</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['new'] }}</span><span class="text-xs text-muted uppercase">New</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['qualified'] }}</span><span class="text-xs text-muted uppercase">Qualified</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['converted'] }}</span><span class="text-xs text-muted uppercase">Converted</span></div>
    </div>

    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" action="{{ route('admin.crm.leads.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search code, name, company, email…" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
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
            <select name="view" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="all" @selected($view === 'all')>All Leads</option>
                <option value="my" @selected($view === 'my')>My Leads</option>
                <option value="unassigned" @selected($view === 'unassigned')>Unassigned</option>
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>

        <div class="flex gap-2">
            <a href="{{ route('admin.crm.leads.export') }}" class="tag hover:border-accent hover:text-accent">Export CSV</a>
            <a href="{{ route('admin.crm.leads.create') }}" class="tag border-accent text-accent">+ Add Lead</a>
        </div>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Company</th>
                        <th>Service / Source</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Assigned</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.leads.show', $lead) }}" class="text-white hover:text-accent">{{ $lead->full_name }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $lead->lead_code }} · {{ $lead->email ?: '—' }}</span>
                            </td>
                            <td class="text-muted">{{ $lead->company_name ?: '—' }}</td>
                            <td class="text-muted">
                                <span class="block text-body">{{ $lead->interested_service ?: '—' }}</span>
                                <span class="block text-xs">{{ $lead->source }}</span>
                            </td>
                            <td><span class="badge {{ $lead->priority->badgeClass() }}">{{ $lead->priority->label() }}</span></td>
                            <td><span class="badge {{ $lead->status->badgeClass() }}">{{ $lead->status->label() }}</span></td>
                            <td class="text-muted">{{ $lead->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.crm.leads.show', $lead) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No leads found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $leads->links('partials.pagination') }}
@endsection
