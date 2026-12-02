@extends('layouts.admin')

@section('title', 'CRM Deals')
@section('heading', 'CRM Deals & Opportunities')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['total'] }}</span><span class="text-xs text-muted uppercase">Total Deals</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['open'] }}</span><span class="text-xs text-muted uppercase">Open Deals</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($summary['pipeline_value'], 2) }}</span><span class="text-xs text-muted uppercase">Pipeline Value</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($summary['weighted_value'], 2) }}</span><span class="text-xs text-muted uppercase">Weighted Value</span></div>
    </div>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.crm.deals.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search code or title…" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
            <select name="stage" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All stages</option>
                @foreach ($stages as $opt)
                    <option value="{{ $opt->value }}" @selected($stage === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>

        <div class="flex gap-2">
            <a href="{{ route('admin.crm.deals.pipeline') }}" class="tag hover:border-accent hover:text-accent">Kanban Pipeline</a>
            <a href="{{ route('admin.crm.deals.create') }}" class="tag border-accent text-accent">+ New Deal</a>
        </div>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Deal</th>
                        <th>Company</th>
                        <th>Value</th>
                        <th>Stage</th>
                        <th>Probability</th>
                        <th>Owner</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deals as $deal)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.deals.show', $deal) }}" class="text-white hover:text-accent">{{ $deal->title }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $deal->deal_code }}</span>
                            </td>
                            <td class="text-muted">{{ $deal->company?->name ?? '—' }}</td>
                            <td class="text-white">{{ $deal->currency }} {{ number_format((float) $deal->value, 2) }}</td>
                            <td><span class="badge {{ $deal->stage->badgeClass() }}">{{ $deal->stage->label() }}</span></td>
                            <td class="text-muted">{{ $deal->probability }}%</td>
                            <td class="text-muted">{{ $deal->owner?->name ?? 'Unassigned' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.crm.deals.show', $deal) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No deals found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $deals->links('partials.pagination') }}
@endsection
