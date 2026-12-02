@extends('layouts.app')

@section('title', 'My Invoices')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'My Invoices',
        'lead' => 'Consultancy and project invoices issued for your account.',
    ])

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Due Date</th>
                        <th>Total</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="font-mono text-white">{{ $invoice->invoice_number }}</td>
                            <td class="text-muted">{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td class="text-muted">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="text-white">{{ $invoice->currency }} {{ number_format($invoice->outstanding_amount, 2) }}</td>
                            <td><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('dashboard.crm.invoices.show', $invoice) }}" class="text-xs text-accent uppercase">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $invoices->links('partials.pagination') }}
    </div>
@endsection
