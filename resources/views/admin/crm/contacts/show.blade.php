@extends('layouts.admin')

@section('title', $contact->full_name)
@section('heading', "{$contact->full_name} ({$contact->contact_code})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            <span class="badge {{ $contact->status === 'active' ? 'badge--on' : 'badge--off' }}">{{ ucfirst($contact->status) }}</span>
            @if ($contact->is_decision_maker)<span class="tag border-accent text-accent">Decision Maker</span>@endif
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.crm.deals.create', ['contact_id' => $contact->id, 'company_id' => $contact->company_id]) }}" class="tag">+ New Deal</a>
            <a href="{{ route('admin.crm.contacts.edit', $contact) }}" class="tag border-accent text-accent">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="admin-card space-y-3 text-sm">
            <h2 class="text-lg text-white">Profile</h2>
            <div><span class="text-muted">Company:</span>
                @if ($contact->company)
                    <a href="{{ route('admin.crm.companies.show', $contact->company) }}" class="text-accent">{{ $contact->company->name }}</a>
                @else
                    <span class="text-white">—</span>
                @endif
            </div>
            <div><span class="text-muted">Email:</span> <span class="text-white">{{ $contact->email ?: '—' }}</span></div>
            <div><span class="text-muted">Phone:</span> <span class="text-white">{{ $contact->phone ?: '—' }}</span></div>
            <div><span class="text-muted">Designation:</span> <span class="text-white">{{ $contact->designation ?: '—' }}</span></div>
            <div><span class="text-muted">Assigned To:</span> <span class="text-white">{{ $contact->assignee?->name ?? '—' }}</span></div>
        </section>

        <section class="admin-card lg:col-span-2">
            <h2 class="mb-3 text-lg text-white">Associated Deals ({{ $contact->deals->count() }})</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($contact->deals as $deal)
                    <li class="flex justify-between border-b border-line pb-2 last:border-0">
                        <a href="{{ route('admin.crm.deals.show', $deal) }}" class="text-white hover:text-accent">{{ $deal->title }}</a>
                        <span class="text-muted">{{ $deal->stage->label() }} · {{ $deal->currency }} {{ number_format((float) $deal->value, 2) }}</span>
                    </li>
                @empty
                    <li class="text-muted">No deals yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
