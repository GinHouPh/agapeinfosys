@extends('layouts.admin')

@section('title', 'Stock Entries')
@section('heading', 'Stock Entries & Stock Ledger')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Stock Entry</h2>
        <form method="POST" action="{{ route('admin.erp.stock.entries.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="purpose" class="input" required>
                @foreach ($purposes as $p)
                    <option value="{{ $p->value }}">{{ $p->label() }}</option>
                @endforeach
            </select>
            <input type="date" name="posting_date" value="{{ now()->toDateString() }}" class="input" required>
            <select name="from_warehouse_id" class="input">
                <option value="">Source Warehouse (for Issue/Transfer)</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                @endforeach
            </select>
            <select name="to_warehouse_id" class="input">
                <option value="">Target Warehouse (for Receipt/Transfer)</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                @endforeach
            </select>
            <select name="items[0][item_id]" class="input" required>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->item_code }} · {{ $item->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.001" name="items[0][qty]" placeholder="Qty" class="input" required>
            <input type="number" step="0.01" name="items[0][basic_rate]" placeholder="Rate" class="input">
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="submit_now" value="1" checked> Submit immediately
            </label>
            <button type="submit" class="btn sm:col-span-3">Save Stock Entry<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card mb-6 overflow-x-auto">
        <h2 class="mb-4 text-base text-white">Stock Entries</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Number</th>
                    <th class="py-2 pr-3">Purpose</th>
                    <th class="py-2 pr-3">Date</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($entries as $se)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $se->entry_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $se->purpose->label() }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $se->posting_date->format('Y-m-d') }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $se->status->badgeClass() }}">{{ $se->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($se->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.erp.stock.entries.submit', $se) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Submit</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $entries->links() }}</div>
    </section>
@endsection
