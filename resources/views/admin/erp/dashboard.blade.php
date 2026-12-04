@extends('layouts.admin')

@section('title', 'ERP Overview')
@section('heading', 'ERP Suite Overview')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-muted">
                Active Company: <span class="text-white">{{ $company?->name ?? 'Not configured' }}</span>
                @if ($company)
                    <span class="tag ml-2">{{ $company->default_currency }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.erp.reports') }}" class="tag border-accent text-accent">Financial Reports</a>
            <a href="{{ route('admin.erp.selling.sales-invoices.index') }}" class="btn">New Sales Invoice<span class="btn__strip"></span></a>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Accounts Receivable</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ number_format($totalReceivables, 2) }}</p>
            <p class="mt-1 text-xs text-muted">Unpaid sales invoices</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Accounts Payable</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ number_format($totalPayables, 2) }}</p>
            <p class="mt-1 text-xs text-muted">Unpaid purchase invoices</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Stock Valuation</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ number_format($totalStockValue, 2) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $counts['items'] }} active item(s)</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Net Profit (YTD)</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ number_format($pl['net_profit'], 2) }}</p>
            <p class="mt-1 text-xs text-muted">Income {{ number_format($pl['total_income'], 2) }}</p>
        </div>
        <div class="admin-card">
            <p class="text-xs text-muted uppercase">Fixed Assets</p>
            <p class="mt-2 font-mono text-2xl text-white">{{ number_format($totalAssetValue, 2) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $counts['work_orders'] }} work order(s)</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="admin-card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base text-white">Recent General Ledger Postings</h2>
                <a href="{{ route('admin.erp.reports') }}" class="text-xs text-accent">Full GL Explorer →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs text-muted uppercase">
                        <tr>
                            <th class="py-2 pr-3">Date</th>
                            <th class="py-2 pr-3">Voucher</th>
                            <th class="py-2 pr-3">Account</th>
                            <th class="py-2 pr-3 text-right">Debit</th>
                            <th class="py-2 text-right">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentGl as $gl)
                            <tr>
                                <td class="py-2 pr-3 font-mono text-xs text-muted">{{ $gl->posting_date->format('Y-m-d') }}</td>
                                <td class="py-2 pr-3 text-white">{{ $gl->voucher_number }}</td>
                                <td class="py-2 pr-3 text-body">{{ $gl->account?->name }}</td>
                                <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $gl->debit, 2) }}</td>
                                <td class="py-2 text-right font-mono text-white">{{ number_format((float) $gl->credit, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-muted">No GL entries posted yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card space-y-3">
            <h2 class="text-base text-white">Quick Navigation</h2>
            <div class="grid gap-2 text-sm">
                <a href="{{ route('admin.erp.selling.sales-orders.index') }}" class="tag justify-between">Sales Orders <span>{{ $counts['sales_orders'] }}</span></a>
                <a href="{{ route('admin.erp.buying.purchase-orders.index') }}" class="tag justify-between">Purchase Orders <span>{{ $counts['purchase_orders'] }}</span></a>
                <a href="{{ route('admin.erp.accounting.journal-entries.index') }}" class="tag">Journal Entries</a>
                <a href="{{ route('admin.erp.accounting.payment-entries.index') }}" class="tag">Payment Entries</a>
                <a href="{{ route('admin.erp.stock.entries.index') }}" class="tag">Stock Entries</a>
                <a href="{{ route('admin.erp.manufacturing.work-orders.index') }}" class="tag">Manufacturing Work Orders</a>
                <a href="{{ route('admin.erp.setup.index') }}" class="tag">Company & Fiscal Setup</a>
            </div>
        </section>
    </div>
@endsection
