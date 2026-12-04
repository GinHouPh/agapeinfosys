@extends('layouts.admin')

@section('title', 'Warehouses & Stock')
@section('heading', 'Warehouses & Real-Time Stock Balance')

@section('content')
    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">New Warehouse</h2>
            <form method="POST" action="{{ route('admin.erp.stock.warehouses.store') }}" class="grid gap-3 sm:grid-cols-3">
                @csrf
                <select name="company_id" class="input" required>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="code" placeholder="Code (e.g. WH-MAIN)" class="input" required>
                <input type="text" name="name" placeholder="Warehouse Name" class="input" required>
                <button type="submit" class="btn sm:col-span-3">Add Warehouse<span class="btn__strip"></span></button>
            </form>
        </section>

        <section class="admin-card space-y-3">
            <h2 class="text-base text-white">Warehouses</h2>
            <div class="divide-y divide-line text-sm">
                @foreach ($warehouses as $wh)
                    <div class="flex items-center justify-between py-2">
                        <span class="text-white">{{ $wh->name }}</span>
                        <span class="tag">{{ $wh->code }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="admin-card overflow-x-auto">
        <h2 class="mb-4 text-base text-white">Stock Balance (Bins)</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Item</th>
                    <th class="py-2 pr-3">Warehouse</th>
                    <th class="py-2 pr-3 text-right">Qty</th>
                    <th class="py-2 pr-3 text-right">Valuation Rate</th>
                    <th class="py-2 text-right">Stock Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($bins as $bin)
                    <tr>
                        <td class="py-2 pr-3 text-white">{{ $bin->item?->item_code }} · {{ $bin->item?->name }}</td>
                        <td class="py-2 pr-3 text-body">{{ $bin->warehouse?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $bin->actual_qty, 3) }} {{ $bin->item?->uom?->abbreviation }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-muted">{{ number_format((float) $bin->valuation_rate, 2) }}</td>
                        <td class="py-2 text-right font-mono text-white">{{ number_format((float) $bin->stock_value, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">No stock in any warehouse yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
