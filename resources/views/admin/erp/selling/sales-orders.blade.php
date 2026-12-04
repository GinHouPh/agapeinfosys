@extends('layouts.admin')

@section('title', 'Sales Orders')
@section('heading', 'Sales Orders')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Sales Order</h2>
        <form method="POST" action="{{ route('admin.erp.selling.sales-orders.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="customer_id" class="input" required>
                @foreach ($customers as $cust)
                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                @endforeach
            </select>
            <input type="date" name="transaction_date" value="{{ now()->toDateString() }}" class="input" required>
            <select name="items[0][item_id]" class="input" required>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->item_code }} · {{ $item->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.001" name="items[0][qty]" value="1" placeholder="Qty" class="input" required>
            <input type="number" step="0.01" name="items[0][rate]" placeholder="Rate" class="input" required>
            <select name="tax_template_id" class="input">
                <option value="">No Tax</option>
                @foreach ($taxTemplates as $t)
                    <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->rate }}%)</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="submit_now" value="1" checked> Submit immediately
            </label>
            <button type="submit" class="btn">Save Sales Order<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Order</th>
                    <th class="py-2 pr-3">Customer</th>
                    <th class="py-2 pr-3 text-right">Grand Total</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($orders as $order)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $order->order_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $order->customer?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $order->grand_total, 2) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($order->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.erp.selling.sales-orders.submit', $order) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Submit</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $orders->links() }}</div>
    </section>
@endsection
