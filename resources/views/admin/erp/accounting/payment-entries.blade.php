@extends('layouts.admin')

@section('title', 'Payment Entries')
@section('heading', 'Payment Entries')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">Record Payment Entry</h2>
        <form method="POST" action="{{ route('admin.erp.accounting.payment-entries.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="payment_type" class="input" required>
                @foreach ($paymentTypes as $pt)
                    <option value="{{ $pt->value }}">{{ $pt->label() }}</option>
                @endforeach
            </select>
            <input type="date" name="posting_date" value="{{ now()->toDateString() }}" class="input" required>
            <select name="paid_from_account_id" class="input" required>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">From: {{ $acc->name }}</option>
                @endforeach
            </select>
            <select name="paid_to_account_id" class="input" required>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">To: {{ $acc->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" name="paid_amount" placeholder="Amount" class="input" required>
            <input type="text" name="payment_method" value="bank_transfer" placeholder="Method" class="input" required>
            <input type="text" name="reference_no" placeholder="Cheque / UTR Ref" class="input">
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="submit_now" value="1" checked> Submit immediately
            </label>
            <button type="submit" class="btn sm:col-span-3">Save Payment Entry<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Number</th>
                    <th class="py-2 pr-3">Type</th>
                    <th class="py-2 pr-3">From → To</th>
                    <th class="py-2 pr-3 text-right">Amount</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($payments as $pe)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $pe->payment_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $pe->payment_type->label() }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $pe->paidFromAccount?->name }} → {{ $pe->paidToAccount?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $pe->paid_amount, 2) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $pe->status->badgeClass() }}">{{ $pe->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($pe->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.erp.accounting.payment-entries.submit', $pe) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Submit</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $payments->links() }}</div>
    </section>
@endsection
