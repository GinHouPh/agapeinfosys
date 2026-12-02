@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'Invoice '.$invoice->invoice_number,
        'lead' => 'Issued '.$invoice->invoice_date->format('d M Y'),
    ])

    <div class="admin-card space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
            <button type="button" onclick="window.print()" class="tag print:hidden">Print / PDF</button>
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
            <div class="flex justify-between"><span class="text-muted">Total</span><span class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Paid</span><span class="text-white">{{ $invoice->currency }} {{ number_format((float) $invoice->paid_amount, 2) }}</span></div>
            <div class="flex justify-between text-base font-semibold"><span class="text-white">Balance Due</span><span class="text-accent">{{ $invoice->currency }} {{ number_format($invoice->outstanding_amount, 2) }}</span></div>
        </div>
    </div>
    </div>
@endsection
