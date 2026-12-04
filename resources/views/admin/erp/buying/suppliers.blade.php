@extends('layouts.admin')

@section('title', 'Suppliers')
@section('heading', 'Suppliers')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Supplier</h2>
        <form method="POST" action="{{ route('admin.erp.buying.suppliers.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <input type="text" name="name" placeholder="Supplier Name" class="input" required>
            <input type="text" name="supplier_group" value="General" placeholder="Group" class="input" required>
            <input type="email" name="email" placeholder="Email" class="input">
            <input type="text" name="phone" placeholder="Phone" class="input">
            <input type="text" name="tax_id" placeholder="GST / Tax ID" class="input">
            <input type="text" name="currency" value="INR" placeholder="Currency" class="input" required>
            <button type="submit" class="btn sm:col-span-3">Add Supplier<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Code</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3">Group</th>
                    <th class="py-2 pr-3">Email</th>
                    <th class="py-2">Currency</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($suppliers as $supplier)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $supplier->supplier_code }}</td>
                        <td class="py-2 pr-3 text-body">{{ $supplier->name }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $supplier->supplier_group }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $supplier->email ?? '—' }}</td>
                        <td class="py-2"><span class="tag">{{ $supplier->currency }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $suppliers->links() }}</div>
    </section>
@endsection
