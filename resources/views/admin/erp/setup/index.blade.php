@extends('layouts.admin')

@section('title', 'ERP Setup')
@section('heading', 'ERP Company, Fiscal Year & Master Setup')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">Companies</h2>
            <form method="POST" action="{{ route('admin.erp.setup.companies.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <input type="text" name="name" placeholder="Company Name" class="input" required>
                <input type="text" name="abbr" placeholder="Abbr (e.g. AIPL)" class="input" required>
                <input type="text" name="default_currency" value="INR" placeholder="Currency" class="input" required>
                <input type="text" name="country" value="India" placeholder="Country" class="input" required>
                <button type="submit" class="btn sm:col-span-2">Add Company<span class="btn__strip"></span></button>
            </form>
            <div class="divide-y divide-line text-sm">
                @foreach ($companies as $c)
                    <div class="flex items-center justify-between py-2">
                        <span class="text-white">{{ $c->name }} ({{ $c->abbr }})</span>
                        <span class="tag">{{ $c->default_currency }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">Fiscal Years</h2>
            <form method="POST" action="{{ route('admin.erp.setup.fiscal-years.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <select name="company_id" class="input" required>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" placeholder="FY 2026-27" class="input" required>
                <input type="date" name="start_date" class="input" required>
                <input type="date" name="end_date" class="input" required>
                <button type="submit" class="btn sm:col-span-2">Add Fiscal Year<span class="btn__strip"></span></button>
            </form>
            <div class="divide-y divide-line text-sm">
                @foreach ($fiscalYears as $fy)
                    <div class="flex items-center justify-between py-2">
                        <span class="text-white">{{ $fy->name }}</span>
                        <span class="font-mono text-xs text-muted">{{ $fy->start_date->format('Y-m-d') }} → {{ $fy->end_date->format('Y-m-d') }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">Units of Measure (UOM)</h2>
            <form method="POST" action="{{ route('admin.erp.setup.uoms.store') }}" class="grid gap-3 sm:grid-cols-3">
                @csrf
                <input type="text" name="name" placeholder="Name (e.g. Box)" class="input" required>
                <input type="text" name="abbreviation" placeholder="Abbr (e.g. BOX)" class="input" required>
                <button type="submit" class="btn">Add UOM<span class="btn__strip"></span></button>
            </form>
            <div class="flex flex-wrap gap-2">
                @foreach ($uoms as $uom)
                    <span class="tag">{{ $uom->name }} ({{ $uom->abbreviation }})</span>
                @endforeach
            </div>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">Tax Templates</h2>
            <form method="POST" action="{{ route('admin.erp.setup.tax-templates.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <select name="company_id" class="input" required>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" placeholder="GST 18%" class="input" required>
                <select name="type" class="input" required>
                    <option value="sales">Sales</option>
                    <option value="purchase">Purchase</option>
                </select>
                <input type="number" step="0.01" name="rate" placeholder="Rate %" class="input" required>
                <select name="account_id" class="input sm:col-span-2" required>
                    @foreach ($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn sm:col-span-2">Add Tax Template<span class="btn__strip"></span></button>
            </form>
            <div class="divide-y divide-line text-sm">
                @foreach ($taxTemplates as $tax)
                    <div class="flex items-center justify-between py-2">
                        <span class="text-white">{{ $tax->name }} ({{ ucfirst($tax->type) }})</span>
                        <span class="font-mono text-muted">{{ $tax->rate }}%</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
