@extends('layouts.admin')

@section('title', 'Fixed Assets')
@section('heading', 'Fixed Assets & Depreciation')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">Register Fixed Asset</h2>
        <form method="POST" action="{{ route('admin.erp.assets.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="text" name="name" placeholder="Asset Name" class="input" required>
            <input type="text" name="category" value="IT Equipment" placeholder="Category" class="input" required>
            <input type="date" name="purchase_date" value="{{ now()->toDateString() }}" class="input" required>
            <input type="number" step="0.01" name="gross_purchase_amount" placeholder="Gross Amount" class="input" required>
            <select name="depreciation_method" class="input" required>
                <option value="straight_line">Straight Line</option>
                <option value="double_declining">Double Declining</option>
            </select>
            <input type="number" name="useful_life_months" value="36" placeholder="Useful Life (Months)" class="input" required>
            <select name="depreciation_expense_account_id" class="input">
                <option value="">Depreciation Expense Account</option>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                @endforeach
            </select>
            <select name="accumulated_depreciation_account_id" class="input">
                <option value="">Accumulated Dep. Account</option>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn sm:col-span-3">Register Asset<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Code</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3 text-right">Gross</th>
                    <th class="py-2 pr-3 text-right">Accumulated Dep.</th>
                    <th class="py-2 pr-3 text-right">Current Value</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($assets as $asset)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $asset->asset_code }}</td>
                        <td class="py-2 pr-3 text-body">{{ $asset->name }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $asset->gross_purchase_amount, 2) }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-muted">{{ number_format((float) $asset->accumulated_depreciation, 2) }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $asset->current_value, 2) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $asset->status->badgeClass() }}">{{ $asset->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.erp.assets.depreciate', $asset) }}" class="inline">
                                @csrf
                                <button type="submit" class="tag border-accent text-accent">Post Monthly Dep.</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $assets->links() }}</div>
    </section>
@endsection
