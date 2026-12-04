@extends('layouts.admin')

@section('title', 'ERP Customers')
@section('heading', 'Customers')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Customer</h2>
        <form method="POST" action="{{ route('admin.erp.selling.customers.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <input type="text" name="name" placeholder="Customer Name" class="input" required>
            <input type="text" name="customer_group" value="Commercial" placeholder="Group" class="input" required>
            <input type="text" name="territory" value="India" placeholder="Territory" class="input" required>
            <input type="email" name="email" placeholder="Email" class="input">
            <input type="text" name="phone" placeholder="Phone" class="input">
            <input type="text" name="currency" value="INR" placeholder="Currency" class="input" required>
            <select name="crm_company_id" class="input">
                <option value="">Link CRM Company (Optional)</option>
                @foreach ($crmCompanies as $cc)
                    <option value="{{ $cc->id }}">{{ $cc->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn sm:col-span-2">Add Customer<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Code</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3">Group</th>
                    <th class="py-2 pr-3">CRM Link</th>
                    <th class="py-2">Currency</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($customers as $customer)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $customer->customer_code }}</td>
                        <td class="py-2 pr-3 text-body">{{ $customer->name }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $customer->customer_group }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $customer->crmCompany?->name ?? '—' }}</td>
                        <td class="py-2"><span class="tag">{{ $customer->currency }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $customers->links() }}</div>
    </section>
@endsection
