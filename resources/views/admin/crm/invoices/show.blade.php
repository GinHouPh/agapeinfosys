@extends('layouts.admin')

@section('title', $invoice->invoice_number)
@section('heading', "Invoice — {$invoice->invoice_number}")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex gap-2">
            <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
            <span class="tag">Outstanding: {{ $invoice->currency }} {{ number_format($invoice->outstanding_amount, 2) }}</span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="tag">Print / PDF</button>
            <a href="{{ route('admin.crm.invoices.edit', $invoice) }}" class="tag">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="admin-card space-y-6 lg:col-span-2">
            <div class="flex justify-between border-b border-line pb-4">
                <div>
                    <h2 class="text-xl text-white">{{ $invoice->invoice_number }}</h2>
                    <p class="text-xs text-muted">Date: {{ $invoice->invoice_date->format('d M Y') }} · Due: {{ $invoice->due_date?->format('d M Y') ?? '—' }}</p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-white">{{ $invoice->company?->name ?? '—' }}</p>
                    <p class="text-muted">{{ $invoice->contact?->full_name ?? '' }}</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Tax %</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="text-white">{{ $item->description }}</td>
                                <td class="text-muted">{{ $item->quantity }}</td>
                                <td class="text-muted">{{ $invoice->currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="text-muted">{{ $item->tax_rate }}%</td>
                                <td class="text-right text-white">{{ $invoice->currency }} {{ number_format((float) $item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ml-auto max-w-xs space-y-2 border-t border-line pt-4 text-sm">
                <div class="flex justify-between"><span class="text-muted">Subtotal</span><span class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">Tax</span><span class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">Paid</span><span class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->paid_amount, 2) }}</span></div>
                <div class="flex justify-between border-t border-line pt-2 text-base font-semibold"><span class="text-white">Balance Due</span><span class="text-accent">{{ $invoice->currency }} {{ number_format($invoice->outstanding_amount, 2) }}</span></div>
            </div>
        </div>

        <div class="space-y-6 print:hidden">
            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Record Payment</h2>
                <form action="{{ route('admin.crm.invoices.payments.store', $invoice) }}" method="POST" class="space-y-3">
                    @csrf
                    <div><label class="mb-1 block text-xs text-muted uppercase">Amount *</label><input type="number" step="0.01" name="amount" value="{{ $invoice->outstanding_amount }}" required class="input"></div>
                    <div><label class="mb-1 block text-xs text-muted uppercase">Date *</label><input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="input"></div>
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Method *</label>
                        <select name="payment_method" class="input">
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="mb-1 block text-xs text-muted uppercase">Transaction Ref</label><input type="text" name="transaction_reference" class="input"></div>
                    <button type="submit" class="btn w-full">Record Payment<span class="btn__strip"></span></button>
                </form>
            </section>

            <section class="admin-card space-y-3">
                <h2 class="text-lg text-white">Payment History</h2>
                @forelse ($invoice->payments as $payment)
                    <div class="border-b border-line pb-2 text-sm last:border-0">
                        <div class="flex justify-between">
                            <span class="font-mono text-white">{{ $payment->payment_reference }}</span>
                            <span class="text-accent">{{ $invoice->currency }} {{ number_format((float) $payment->amount, 2) }}</span>
                        </div>
                        <p class="text-xs text-muted">{{ $payment->payment_date->format('d M Y') }} · {{ $payment->payment_method->label() }}</p>
                    </div>
                @empty
                    <p class="text-sm text-muted">No payments recorded yet.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
