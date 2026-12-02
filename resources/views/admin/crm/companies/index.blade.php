@extends('layouts.admin')

@section('title', 'CRM Companies')
@section('heading', 'CRM Companies')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['total'] }}</span><span class="text-xs text-muted uppercase">Total Companies</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['clients'] }}</span><span class="text-xs text-muted uppercase">Clients</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['prospects'] }}</span><span class="text-xs text-muted uppercase">Prospects</span></div>
        <div class="admin-card"><span class="block font-display text-2xl text-white">{{ $summary['active'] }}</span><span class="text-xs text-muted uppercase">Active</span></div>
    </div>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.crm.companies.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search code, name, email, industry…" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
            <select name="type" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All types</option>
                @foreach (['prospect', 'client', 'partner', 'vendor'] as $opt)
                    <option value="{{ $opt }}" @selected($type === $opt)>{{ ucfirst($opt) }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>

        <a href="{{ route('admin.crm.companies.create') }}" class="tag border-accent text-accent">+ Add Company</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Industry / Type</th>
                        <th>Contacts</th>
                        <th>Deals</th>
                        <th>Projects</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companies as $company)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.companies.show', $company) }}" class="text-white hover:text-accent">{{ $company->name }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $company->company_code }} · {{ $company->email ?: '—' }}</span>
                            </td>
                            <td class="text-muted">
                                <span class="block text-body">{{ $company->industry ?: '—' }}</span>
                                <span class="block text-xs">{{ ucfirst($company->company_type) }}</span>
                            </td>
                            <td class="text-white">{{ $company->contacts_count }}</td>
                            <td class="text-white">{{ $company->deals_count }}</td>
                            <td class="text-white">{{ $company->projects_count }}</td>
                            <td><span class="badge {{ $company->status === 'active' ? 'badge--on' : 'badge--off' }}">{{ ucfirst($company->status) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.crm.companies.show', $company) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No companies found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $companies->links('partials.pagination') }}
@endsection
