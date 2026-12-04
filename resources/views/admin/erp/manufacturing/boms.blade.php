@extends('layouts.admin')

@section('title', 'Bills of Materials')
@section('heading', 'Bills of Materials (BOM)')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Bill of Materials</h2>
        <form method="POST" action="{{ route('admin.erp.manufacturing.boms.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="item_id" class="input" required>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">Finished Item: {{ $item->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.001" name="quantity" value="1" placeholder="Output Qty" class="input" required>
            <select name="items[0][item_id]" class="input" required>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">Raw Material: {{ $item->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.001" name="items[0][qty]" value="1" placeholder="Material Qty" class="input" required>
            <input type="number" step="0.01" name="items[0][rate]" value="0" placeholder="Material Rate" class="input" required>
            <button type="submit" class="btn sm:col-span-3">Create BOM<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">BOM Number</th>
                    <th class="py-2 pr-3">Finished Item</th>
                    <th class="py-2 pr-3 text-right">Qty</th>
                    <th class="py-2 pr-3 text-right">Total Cost</th>
                    <th class="py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($boms as $bom)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $bom->bom_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $bom->item?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $bom->quantity, 3) }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $bom->total_cost, 2) }}</td>
                        <td class="py-2"><span class="badge {{ $bom->status->badgeClass() }}">{{ $bom->status->label() }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $boms->links() }}</div>
    </section>
@endsection
