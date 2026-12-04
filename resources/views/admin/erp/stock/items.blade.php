@extends('layouts.admin')

@section('title', 'ERP Items')
@section('heading', 'Items & Catalog')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Item</h2>
        <form method="POST" action="{{ route('admin.erp.stock.items.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <input type="text" name="name" placeholder="Item Name" class="input" required>
            <input type="text" name="item_group" value="Products" placeholder="Item Group" class="input" required>
            <select name="item_type" class="input" required>
                @foreach ($itemTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            <select name="uom_id" class="input" required>
                @foreach ($uoms as $uom)
                    <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->abbreviation }})</option>
                @endforeach
            </select>
            <select name="default_warehouse_id" class="input">
                <option value="">Default Warehouse</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" name="standard_rate" placeholder="Standard Rate" class="input" required>
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="is_stock_item" value="1" checked> Maintain Stock
            </label>
            <button type="submit" class="btn sm:col-span-2">Create Item<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Code</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3">Type</th>
                    <th class="py-2 pr-3">UOM</th>
                    <th class="py-2 pr-3 text-right">Standard Rate</th>
                    <th class="py-2 text-right">Valuation Rate</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($items as $item)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $item->item_code }}</td>
                        <td class="py-2 pr-3 text-body">{{ $item->name }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $item->item_type->label() }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $item->uom?->abbreviation }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $item->standard_rate, 2) }}</td>
                        <td class="py-2 text-right font-mono text-white">{{ number_format((float) $item->valuation_rate, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $items->links() }}</div>
    </section>
@endsection
