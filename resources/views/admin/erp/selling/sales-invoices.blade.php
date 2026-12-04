@extends('layouts.admin')

@section('title', 'Sales Invoices')
@section('heading', 'Sales Invoices (Accounts Receivable)')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Sales Invoice</h2>
        <form method="POST" action="{{ route('admin.erp.selling.sales-invoices.store') }}" class="grid gap-3 sm:grid-cols-3">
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
            <input type="date" name="posting_date" value="{{ now()->toDateString() }}" class="input" required>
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
                <input type="checkbox" name="submit_now" value="1" checked> Submit & Post to GL
            </label>
            <button type="submit" class="btn">Save Sales Invoice<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Invoice</th>
                    <th class="py-2 pr-3">Customer</th>
                    <th class="py-2 pr-3 text-right">Grand Total</th>
                    <th class="py-2 pr-3 text-right">Paid</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($invoices as $inv)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $inv->invoice_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $inv->customer?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $inv->grand_total, 2) }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-muted">{{ number_format((float) $inv->paid_amount, 2) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $inv->status->badgeClass() }}">{{ $inv->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($inv->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.erp.selling.sales-invoices.submit', $inv) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Submit</button>
                                </form>
                            @elseif ($inv->status->value !== 'cancelled')
                                <form method="POST" action="{{ route('admin.erp.selling.sales-invoices.cancel', $inv) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </section>
@endsection
