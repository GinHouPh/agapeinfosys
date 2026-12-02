@extends('layouts.admin')

@section('title', 'CRM Proposals')
@section('heading', 'Business Proposals')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.proposals.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.proposals.create') }}" class="tag border-accent text-accent">+ New Proposal</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Proposal</th>
                        <th>Company</th>
                        <th>Estimated Value</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proposals as $proposal)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.proposals.show', $proposal) }}" class="text-white hover:text-accent">{{ $proposal->title }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $proposal->proposal_number }}</span>
                            </td>
                            <td class="text-muted">{{ $proposal->company?->name ?? '—' }}</td>
                            <td class="text-white">{{ $proposal->currency }} {{ number_format((float) $proposal->estimated_value, 2) }}</td>
                            <td class="text-muted">{{ $proposal->submitted_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge {{ $proposal->status->badgeClass() }}">{{ $proposal->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.proposals.show', $proposal) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-muted">No proposals yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $proposals->links('partials.pagination') }}
@endsection
