@extends('layouts.admin')

@section('title', 'CRM Invoices')
@section('heading', 'CRM Invoices & Payments')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($summary['total_billed'], 2) }}</span><span class="text-xs text-muted uppercase">Total Billed</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($summary['total_collected'], 2) }}</span><span class="text-xs text-muted uppercase">Collected</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($summary['outstanding'], 2) }}</span><span class="text-xs text-muted uppercase">Outstanding</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['overdue_count'] }}</span><span class="text-xs text-muted uppercase">Overdue</span></div>
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.invoices.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.invoices.create') }}" class="tag border-accent text-accent">+ New Invoice</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Company</th>
                        <th>Due Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Outstanding</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td><a href="{{ route('admin.crm.invoices.show', $invoice) }}" class="font-mono text-white hover:text-accent">{{ $invoice->invoice_number }}</a></td>
                            <td class="text-muted">{{ $invoice->company?->name ?? $invoice->contact?->full_name ?? '—' }}</td>
                            <td class="text-muted">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="text-muted">{{ $invoice->currency }} {{ number_format((float) $invoice->paid_amount, 2) }}</td>
                            <td class="text-white">{{ $invoice->currency }} {{ number_format($invoice->outstanding_amount, 2) }}</td>
                            <td><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.invoices.show', $invoice) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-muted">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $invoices->links('partials.pagination') }}
@endsection
