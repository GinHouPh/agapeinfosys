@extends('layouts.admin')

@section('title', 'CRM Reports')
@section('heading', 'CRM Reports & Analytics')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.reports.index') }}" class="flex flex-wrap gap-2">
            <input type="date" name="from" value="{{ $from }}" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
            <input type="date" name="to" value="{{ $to }}" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
            <button type="submit" class="tag hover:border-accent hover:text-accent">Apply Range</button>
        </form>

        <div class="flex gap-2">
            <a href="{{ route('admin.crm.reports.export', ['type' => 'deals']) }}" class="tag">Export Deals CSV</a>
            <a href="{{ route('admin.crm.reports.export', ['type' => 'invoices']) }}" class="tag">Export Invoices CSV</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $metrics['leads_created'] }}</span><span class="text-xs text-muted uppercase">Leads Created ({{ $metrics['lead_conversion_rate'] }}% Conv.)</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $metrics['deals_won_count'] }}</span><span class="text-xs text-muted uppercase">Deals Won ({{ number_format($metrics['deals_won_value'], 2) }})</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ number_format($metrics['collected_total'], 2) }}</span><span class="text-xs text-muted uppercase">Collected / {{ number_format($metrics['invoiced_total'], 2) }} Billed</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $metrics['projects_total'] }} / {{ $metrics['tickets_total'] }}</span><span class="text-xs text-muted uppercase">Projects / Tickets</span></div>
    </div>

    <section class="admin-card mt-8 !p-0">
        <div class="px-6 pt-5"><h2 class="text-lg text-white">Salesperson Performance (Won Deals)</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="admin-table">
                <thead>
                    <tr><th>Owner</th><th>Deals Won</th><th>Revenue Won</th></tr>
                </thead>
                <tbody>
                    @forelse ($salesByOwner as $row)
                        <tr>
                            <td class="text-white">{{ $row['owner'] }}</td>
                            <td class="text-muted">{{ $row['won_count'] }}</td>
                            <td class="text-white">{{ number_format($row['won_value'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-muted">No won deals in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
