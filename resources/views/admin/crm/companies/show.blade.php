@extends('layouts.admin')

@section('title', $company->name)
@section('heading', "{$company->name} ({$company->company_code})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <span class="badge {{ $company->status === 'active' ? 'badge--on' : 'badge--off' }}">{{ ucfirst($company->status) }}</span>
            <span class="tag">{{ ucfirst($company->company_type) }}</span>
            @if ($company->industry)<span class="tag">{{ $company->industry }}</span>@endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.crm.contacts.create', ['company_id' => $company->id]) }}" class="tag">+ Add Contact</a>
            <a href="{{ route('admin.crm.deals.create', ['company_id' => $company->id]) }}" class="tag">+ New Deal</a>
            <a href="{{ route('admin.crm.quotations.create', ['company_id' => $company->id]) }}" class="tag">+ Quotation</a>
            <a href="{{ route('admin.crm.invoices.create', ['company_id' => $company->id]) }}" class="tag">+ Invoice</a>
            @if ($company->website)
                <form action="{{ route('admin.crm.enrich') }}" method="POST">
                    @csrf
                    <input type="hidden" name="subject_kind" value="company">
                    <input type="hidden" name="subject_id" value="{{ $company->id }}">
                    <button type="submit" class="tag hover:border-accent hover:text-accent">Enrich from Website</button>
                </form>
            @endif
            <a href="{{ route('admin.crm.companies.edit', $company) }}" class="tag border-accent text-accent">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="admin-card space-y-3 text-sm">
            <h2 class="text-lg text-white">Company Details</h2>
            <div><span class="text-muted">Email:</span> <span class="text-white">{{ $company->email ?: '—' }}</span></div>
            <div><span class="text-muted">Phone:</span> <span class="text-white">{{ $company->phone ?: '—' }}</span></div>
            <div><span class="text-muted">Website:</span> <span class="text-white">{{ $company->website ?: '—' }}</span></div>
            <div><span class="text-muted">GSTIN:</span> <span class="text-white">{{ $company->gstin ?: '—' }}</span></div>
            <div><span class="text-muted">Account Manager:</span> <span class="text-white">{{ $company->accountManager?->name ?? '—' }}</span></div>
            <div><span class="text-muted">Location:</span> <span class="text-white">{{ collect([$company->city, $company->country])->filter()->implode(', ') ?: '—' }}</span></div>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card">
                <h2 class="mb-3 text-lg text-white">Contacts ({{ $company->contacts->count() }})</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($company->contacts as $contact)
                        <li class="flex justify-between border-b border-line pb-2 last:border-0">
                            <a href="{{ route('admin.crm.contacts.show', $contact) }}" class="text-white hover:text-accent">{{ $contact->full_name }}</a>
                            <span class="text-muted">{{ $contact->designation ?: $contact->email }}</span>
                        </li>
                    @empty
                        <li class="text-muted">No contacts linked.</li>
                    @endforelse
                </ul>
            </section>

            <section class="admin-card">
                <h2 class="mb-3 text-lg text-white">Deals ({{ $company->deals->count() }})</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($company->deals as $deal)
                        <li class="flex justify-between border-b border-line pb-2 last:border-0">
                            <a href="{{ route('admin.crm.deals.show', $deal) }}" class="text-white hover:text-accent">{{ $deal->title }}</a>
                            <span class="text-muted">{{ $deal->stage->label() }} · {{ $deal->currency }} {{ number_format((float) $deal->value, 2) }}</span>
                        </li>
                    @empty
                        <li class="text-muted">No deals yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="admin-card">
                <h2 class="mb-3 text-lg text-white">Projects & Invoices</h2>
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <p class="mb-2 text-xs text-muted uppercase">Projects ({{ $company->projects->count() }})</p>
                        @forelse ($company->projects as $project)
                            <a href="{{ route('admin.crm.projects.show', $project) }}" class="block text-white hover:text-accent">{{ $project->name }} ({{ $project->progress }}%)</a>
                        @empty
                            <p class="text-muted">None</p>
                        @endforelse
                    </div>
                    <div>
                        <p class="mb-2 text-xs text-muted uppercase">Invoices ({{ $company->invoices->count() }})</p>
                        @forelse ($company->invoices as $invoice)
                            <a href="{{ route('admin.crm.invoices.show', $invoice) }}" class="block text-white hover:text-accent">{{ $invoice->invoice_number }} · {{ $invoice->status->label() }}</a>
                        @empty
                            <p class="text-muted">None</p>
                        @endforelse
                    </div>
                </div>
            </section>

            @include('admin.crm.partials.notes-and-sla', ['subject' => $company, 'kind' => 'company'])
        </div>
    </div>
@endsection
