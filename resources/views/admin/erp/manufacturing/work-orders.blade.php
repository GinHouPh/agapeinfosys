@extends('layouts.admin')

@section('title', 'Work Orders')
@section('heading', 'Manufacturing Work Orders')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Work Order</h2>
        <form method="POST" action="{{ route('admin.erp.manufacturing.work-orders.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="bom_id" class="input" required>
                @foreach ($boms as $bom)
                    <option value="{{ $bom->id }}">{{ $bom->bom_number }} — {{ $bom->item?->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.001" name="qty" value="1" placeholder="Qty to Produce" class="input" required>
            <select name="source_warehouse_id" class="input" required>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">Source: {{ $wh->name }}</option>
                @endforeach
            </select>
            <select name="target_warehouse_id" class="input" required>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">Target: {{ $wh->name }}</option>
                @endforeach
            </select>
            <input type="date" name="planned_start_date" value="{{ now()->toDateString() }}" class="input">
            <button type="submit" class="btn sm:col-span-3">Create Work Order<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Work Order</th>
                    <th class="py-2 pr-3">Item</th>
                    <th class="py-2 pr-3 text-right">Planned / Produced</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($workOrders as $wo)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $wo->work_order_number }}</td>
                        <td class="py-2 pr-3 text-body">{{ $wo->productionItem?->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $wo->produced_qty, 3) }} / {{ number_format((float) $wo->qty, 3) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $wo->status->badgeClass() }}">{{ $wo->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($wo->status->value !== 'completed' && $wo->status->value !== 'cancelled')
                                <form method="POST" action="{{ route('admin.erp.manufacturing.work-orders.complete', $wo) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Complete Production</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $workOrders->links() }}</div>
    </section>
@endsection
