@extends('layouts.admin')

@section('title', $quotation->quotation_number)
@section('heading', "Quotation — {$quotation->quotation_number}")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="tag">Print / PDF</button>
            <a href="{{ route('admin.crm.quotations.edit', $quotation) }}" class="tag">Edit</a>
            <form action="{{ route('admin.crm.quotations.convert-to-invoice', $quotation) }}" method="POST">
                @csrf
                <button type="submit" class="tag border-accent text-accent">Convert to Invoice</button>
            </form>
        </div>
    </div>

    <div class="admin-card space-y-6">
        <div class="flex flex-wrap justify-between gap-4 border-b border-line pb-4">
            <div>
                <h2 class="text-xl text-white">{{ $quotation->quotation_number }}</h2>
                <p class="text-sm text-muted">Date: {{ $quotation->quotation_date->format('d M Y') }} · Valid Until: {{ $quotation->valid_until?->format('d M Y') ?? '—' }}</p>
            </div>
            <div class="text-right text-sm">
                <p class="text-white">{{ $quotation->company?->name ?? '—' }}</p>
                <p class="text-muted">{{ $quotation->contact?->full_name ?? '' }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Tax %</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quotation->items as $item)
                        <tr>
                            <td class="text-white">{{ $item->description }}</td>
                            <td class="text-muted">{{ $item->quantity }}</td>
                            <td class="text-muted">{{ $quotation->currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-muted">{{ $item->tax_rate }}%</td>
                            <td class="text-right text-white">{{ $quotation->currency }} {{ number_format((float) $item->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ml-auto max-w-xs space-y-2 border-t border-line pt-4 text-sm">
            <div class="flex justify-between"><span class="text-muted">Subtotal</span><span class="text-white">{{ $quotation->currency }} {{ number_format((float) $quotation->subtotal, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Discount</span><span class="text-white">-{{ $quotation->currency }} {{ number_format((float) $quotation->discount_amount, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Tax</span><span class="text-white">{{ $quotation->currency }} {{ number_format((float) $quotation->tax_amount, 2) }}</span></div>
            <div class="flex justify-between border-t border-line pt-2 text-base font-semibold"><span class="text-white">Grand Total</span><span class="text-accent">{{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</span></div>
        </div>
    </div>
@endsection
