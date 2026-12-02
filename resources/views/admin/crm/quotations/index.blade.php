@extends('layouts.admin')

@section('title', 'CRM Quotations')
@section('heading', 'Quotations')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.quotations.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.quotations.create') }}" class="tag border-accent text-accent">+ New Quotation</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Quotation #</th>
                        <th>Company / Contact</th>
                        <th>Date</th>
                        <th>Valid Until</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quotations as $quotation)
                        <tr>
                            <td><a href="{{ route('admin.crm.quotations.show', $quotation) }}" class="font-mono text-white hover:text-accent">{{ $quotation->quotation_number }}</a></td>
                            <td class="text-muted">{{ $quotation->company?->name ?? $quotation->contact?->full_name ?? '—' }}</td>
                            <td class="text-muted">{{ $quotation->quotation_date->format('d M Y') }}</td>
                            <td class="text-muted">{{ $quotation->valid_until?->format('d M Y') ?? '—' }}</td>
                            <td class="text-white">{{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</td>
                            <td><span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.quotations.show', $quotation) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No quotations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $quotations->links('partials.pagination') }}
@endsection
