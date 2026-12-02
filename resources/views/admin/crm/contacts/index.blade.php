@extends('layouts.admin')

@section('title', 'CRM Contacts')
@section('heading', 'CRM Contacts')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.crm.contacts.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search code, name, email…" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
            <select name="company_id" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All companies</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}" @selected($companyId === $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>

        <a href="{{ route('admin.crm.contacts.create') }}" class="tag border-accent text-accent">+ Add Contact</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Contact</th>
                        <th>Company</th>
                        <th>Designation</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contacts as $contact)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.contacts.show', $contact) }}" class="text-white hover:text-accent">{{ $contact->full_name }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $contact->contact_code }} · {{ $contact->email ?: '—' }}</span>
                            </td>
                            <td class="text-muted">{{ $contact->company?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $contact->designation ?: '—' }}</td>
                            <td class="text-muted">{{ $contact->phone ?: '—' }}</td>
                            <td class="text-muted">{{ ucfirst($contact->contact_type) }}</td>
                            <td><span class="badge {{ $contact->status === 'active' ? 'badge--on' : 'badge--off' }}">{{ ucfirst($contact->status) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.crm.contacts.show', $contact) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No contacts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $contacts->links('partials.pagination') }}
@endsection
