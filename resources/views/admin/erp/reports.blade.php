@extends('layouts.admin')

@section('title', 'ERP Financial Reports')
@section('heading', 'Financial Statements & General Ledger')

@section('content')
    <form method="GET" action="{{ route('admin.erp.reports') }}" class="admin-card mb-6 flex flex-wrap items-end gap-4">
        <div>
            <label class="label">From Date</label>
            <input type="date" name="from_date" value="{{ $fromDate }}" class="input">
        </div>
        <div>
            <label class="label">To Date</label>
            <input type="date" name="to_date" value="{{ $toDate }}" class="input">
        </div>
        <div>
            <label class="label">Account</label>
            <select name="account_id" class="input">
                <option value="">All Accounts</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((int) request('account_id') === $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Apply Filter<span class="btn__strip"></span></button>
    </form>

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <section class="admin-card">
            <h2 class="mb-3 text-base text-white">Trial Balance</h2>
            <table class="w-full text-sm">
                <thead class="border-b border-line text-xs text-muted">
                    <tr>
                        <th class="py-1 text-left">Account</th>
                        <th class="py-1 text-right">Debit</th>
                        <th class="py-1 text-right">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($trialBalance['rows'] as $row)
                        <tr>
                            <td class="py-1.5 text-body">{{ $row['account']->name }}</td>
                            <td class="py-1.5 text-right font-mono text-white">{{ number_format($row['closing_debit'], 2) }}</td>
                            <td class="py-1.5 text-right font-mono text-white">{{ number_format($row['closing_credit'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line font-mono text-white">
                    <tr>
                        <td class="py-2">Total</td>
                        <td class="py-2 text-right">{{ number_format($trialBalance['total_debit'], 2) }}</td>
                        <td class="py-2 text-right">{{ number_format($trialBalance['total_credit'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <section class="admin-card">
            <h2 class="mb-3 text-base text-white">Profit & Loss</h2>
            <p class="mb-2 text-xs text-muted uppercase">Income</p>
            @foreach ($profitAndLoss['income'] as $row)
                <div class="flex justify-between py-1 text-sm">
                    <span class="text-body">{{ $row['account']->name }}</span>
                    <span class="font-mono text-white">{{ number_format($row['amount'], 2) }}</span>
                </div>
            @endforeach
            <p class="mt-3 mb-2 text-xs text-muted uppercase">Expense</p>
            @foreach ($profitAndLoss['expense'] as $row)
                <div class="flex justify-between py-1 text-sm">
                    <span class="text-body">{{ $row['account']->name }}</span>
                    <span class="font-mono text-white">{{ number_format($row['amount'], 2) }}</span>
                </div>
            @endforeach
            <div class="mt-4 flex justify-between border-t border-line pt-2 font-mono text-white">
                <span>Net Profit</span>
                <span>{{ number_format($profitAndLoss['net_profit'], 2) }}</span>
            </div>
        </section>

        <section class="admin-card">
            <h2 class="mb-3 text-base text-white">Balance Sheet</h2>
            <p class="mb-2 text-xs text-muted uppercase">Assets ({{ number_format($balanceSheet['total_assets'], 2) }})</p>
            @foreach ($balanceSheet['assets'] as $row)
                <div class="flex justify-between py-1 text-sm">
                    <span class="text-body">{{ $row['account']->name }}</span>
                    <span class="font-mono text-white">{{ number_format($row['amount'], 2) }}</span>
                </div>
            @endforeach
            <p class="mt-3 mb-2 text-xs text-muted uppercase">Liabilities ({{ number_format($balanceSheet['total_liabilities'], 2) }})</p>
            @foreach ($balanceSheet['liabilities'] as $row)
                <div class="flex justify-between py-1 text-sm">
                    <span class="text-body">{{ $row['account']->name }}</span>
                    <span class="font-mono text-white">{{ number_format($row['amount'], 2) }}</span>
                </div>
            @endforeach
            <div class="mt-4 flex justify-between border-t border-line pt-2 font-mono text-white">
                <span>Equity + Profit</span>
                <span>{{ number_format($balanceSheet['total_equity'] + $balanceSheet['net_profit'], 2) }}</span>
            </div>
        </section>
    </div>

    <section class="admin-card">
        <h2 class="mb-4 text-base text-white">General Ledger Entries</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted uppercase">
                    <tr>
                        <th class="py-2 pr-3">Date</th>
                        <th class="py-2 pr-3">Voucher</th>
                        <th class="py-2 pr-3">Account</th>
                        <th class="py-2 pr-3">Remarks</th>
                        <th class="py-2 pr-3 text-right">Debit</th>
                        <th class="py-2 text-right">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($glEntries as $gl)
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs text-muted">{{ $gl->posting_date->format('Y-m-d') }}</td>
                            <td class="py-2 pr-3 text-white">{{ $gl->voucher_type }} · {{ $gl->voucher_number }}</td>
                            <td class="py-2 pr-3 text-body">{{ $gl->account?->name }}</td>
                            <td class="py-2 pr-3 text-xs text-muted">{{ $gl->remarks }}</td>
                            <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $gl->debit, 2) }}</td>
                            <td class="py-2 text-right font-mono text-white">{{ number_format((float) $gl->credit, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-muted">No GL entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $glEntries->links() }}</div>
    </section>
@endsection
