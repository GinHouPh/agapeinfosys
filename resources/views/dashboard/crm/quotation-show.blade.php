@extends('layouts.app')

@section('title', $quotation->quotation_number)

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'Quotation '.$quotation->quotation_number,
        'lead' => 'Prepared for '.($quotation->company?->name ?? $quotation->contact?->full_name ?? auth()->user()->name),
    ])

    <div class="admin-card space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div>
                <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                <p class="mt-2 text-xs text-muted">Issued {{ $quotation->quotation_date->format('d M Y') }}</p>
            </div>
            @if (in_array($quotation->status->value, ['sent', 'viewed'], true))
                <div class="flex gap-2">
                    <form action="{{ route('dashboard.crm.quotations.respond', $quotation) }}" method="POST">
                        @csrf
                        <input type="hidden" name="decision" value="accepted">
                        <button type="submit" class="btn">Accept Quotation<span class="btn__strip"></span></button>
                    </form>
                    <form action="{{ route('dashboard.crm.quotations.respond', $quotation) }}" method="POST">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="tag">Decline</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Tax %</th><th class="text-right">Total</th></tr>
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
            <div class="flex justify-between"><span class="text-muted">Tax</span><span class="text-white">{{ $quotation->currency }} {{ number_format((float) $quotation->tax_amount, 2) }}</span></div>
            <div class="flex justify-between text-base font-semibold"><span class="text-white">Total</span><span class="text-accent">{{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</span></div>
        </div>
    </div>
    </div>
@endsection
