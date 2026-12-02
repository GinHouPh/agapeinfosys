@extends('layouts.admin')

@section('title', 'CRM Contracts')
@section('heading', 'Client Contracts')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.contracts.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.contracts.create') }}" class="tag border-accent text-accent">+ New Contract</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Contract</th>
                        <th>Company</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Term</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contracts as $contract)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.contracts.show', $contract) }}" class="text-white hover:text-accent">{{ $contract->title }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $contract->contract_number }}</span>
                            </td>
                            <td class="text-muted">{{ $contract->company?->name ?? '—' }}</td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $contract->contract_type)) }}</td>
                            <td class="text-white">{{ $contract->currency }} {{ number_format((float) $contract->value, 2) }}</td>
                            <td class="text-muted">{{ $contract->start_date?->format('d M Y') ?? '—' }} → {{ $contract->end_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge {{ $contract->status->badgeClass() }}">{{ $contract->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.contracts.show', $contract) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No contracts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $contracts->links('partials.pagination') }}
@endsection
