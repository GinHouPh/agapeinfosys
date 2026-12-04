@extends('layouts.admin')

@section('title', 'Chart of Accounts')
@section('heading', 'Chart of Accounts')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">Add Account</h2>
        <form method="POST" action="{{ route('admin.erp.accounting.accounts.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="company_id" class="input" required>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="text" name="account_number" placeholder="Account Number" class="input">
            <input type="text" name="name" placeholder="Account Name" class="input" required>
            <select name="root_type" class="input" required>
                @foreach ($rootTypes as $rt)
                    <option value="{{ $rt->value }}">{{ $rt->label() }}</option>
                @endforeach
            </select>
            <select name="account_type" class="input" required>
                @foreach ($accountTypes as $at)
                    <option value="{{ $at->value }}">{{ $at->label() }}</option>
                @endforeach
            </select>
            <select name="parent_id" class="input">
                <option value="">No Parent Group</option>
                @foreach ($parentAccounts as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="is_group" value="1"> Is Group Account
            </label>
            <button type="submit" class="btn sm:col-span-2">Create Account<span class="btn__strip"></span></button>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Number</th>
                    <th class="py-2 pr-3">Name</th>
                    <th class="py-2 pr-3">Root Type</th>
                    <th class="py-2 pr-3">Account Type</th>
                    <th class="py-2 pr-3">Parent</th>
                    <th class="py-2">Group</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($accounts as $acc)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-xs text-muted">{{ $acc->account_number ?? '—' }}</td>
                        <td class="py-2 pr-3 text-white">{{ $acc->name }}</td>
                        <td class="py-2 pr-3 text-body">{{ $acc->root_type->label() }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $acc->account_type->label() }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $acc->parent?->name ?? '—' }}</td>
                        <td class="py-2"><span class="tag">{{ $acc->is_group ? 'Group' : 'Ledger' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
