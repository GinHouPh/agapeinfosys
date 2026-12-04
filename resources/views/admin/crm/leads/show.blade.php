@extends('layouts.admin')

@section('title', $lead->full_name)
@section('heading', "{$lead->full_name} ({$lead->lead_code})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <span class="badge {{ $lead->status->badgeClass() }}">{{ $lead->status->label() }}</span>
            <span class="badge {{ $lead->priority->badgeClass() }}">{{ $lead->priority->label() }}</span>
            <span class="tag">Score: {{ $lead->score }}</span>
            <span class="tag">Source: {{ $lead->source }}</span>
        </div>

        <div class="flex gap-2">
            @if ($lead->website)
                <form action="{{ route('admin.crm.enrich') }}" method="POST">
                    @csrf
                    <input type="hidden" name="subject_kind" value="lead">
                    <input type="hidden" name="subject_id" value="{{ $lead->id }}">
                    <button type="submit" class="tag hover:border-accent hover:text-accent">Enrich from Website</button>
                </form>
            @endif
            <a href="{{ route('admin.crm.leads.edit', $lead) }}" class="tag hover:border-accent hover:text-accent">Edit Lead</a>
            <form action="{{ route('admin.crm.leads.destroy', $lead) }}" method="POST" onsubmit="return confirm('Archive this lead?');">
                @csrf @method('DELETE')
                <button type="submit" class="tag hover:border-accent hover:text-accent">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Lead Information</h2>
                <div class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><span class="text-muted">Company:</span> <span class="text-white">{{ $lead->company_name ?: '—' }}</span></div>
                    <div><span class="text-muted">Email:</span> <span class="text-white">{{ $lead->email ?: '—' }}</span></div>
                    <div><span class="text-muted">Phone:</span> <span class="text-white">{{ $lead->phone ?: '—' }}</span></div>
                    <div><span class="text-muted">Service:</span> <span class="text-white">{{ $lead->interested_service ?: '—' }}</span></div>
                    <div><span class="text-muted">Budget:</span> <span class="text-white">{{ $lead->estimated_budget ? number_format((float) $lead->estimated_budget, 2) : '—' }}</span></div>
                    <div><span class="text-muted">Assigned To:</span> <span class="text-white">{{ $lead->assignee?->name ?? 'Unassigned' }}</span></div>
                </div>
                @if ($lead->requirements)
                    <div class="border-t border-line pt-4">
                        <p class="mb-1 text-xs text-muted uppercase">Requirements</p>
                        <p class="whitespace-pre-line text-sm text-body">{{ $lead->requirements }}</p>
                    </div>
                @endif
            </section>

            <section class="admin-card space-y-4">
                <h2 class="text-lg text-white">Activities & Follow-ups</h2>
                <form action="{{ route('admin.crm.activities.store') }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                    @csrf
                    <input type="hidden" name="subject_kind" value="lead">
                    <input type="hidden" name="subject_id" value="{{ $lead->id }}">
                    <input type="hidden" name="status" value="not_started">
                    <input type="hidden" name="priority" value="medium">
                    <input type="text" name="subject" required placeholder="Log call, meeting, task…" class="input sm:col-span-2">
                    <select name="type" class="input">
                        <option value="call">Call</option>
                        <option value="meeting">Meeting</option>
                        <option value="follow_up">Follow-up</option>
                        <option value="task">Task</option>
                    </select>
                    <button type="submit" class="tag border-accent text-accent">+ Log Activity</button>
                </form>

                <ul class="space-y-3 pt-2">
                    @forelse ($lead->activities as $activity)
                        <li class="flex items-center justify-between border-b border-line pb-2 text-sm last:border-0">
                            <div>
                                <span class="text-white">{{ $activity->subject }}</span>
                                <span class="block text-xs text-muted">{{ $activity->type->label() }} · {{ $activity->status->label() }} · {{ $activity->created_at->format('d M Y') }}</span>
                            </div>
                            @if ($activity->status->value !== 'completed')
                                <form action="{{ route('admin.crm.activities.complete', $activity) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="tag">Complete</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-muted">No activities recorded yet.</li>
                    @endforelse
                </ul>
            </section>

            @include('admin.crm.partials.notes-and-sla', ['subject' => $lead, 'kind' => 'lead', 'showStatusHistory' => true])
        </div>

        <div class="space-y-6">
            @if ($lead->status->value === 'converted')
                <section class="admin-card space-y-3">
                    <h2 class="text-lg text-white">Converted Records</h2>
                    <p class="text-xs text-muted">Converted on {{ $lead->converted_at?->format('d M Y, H:i') }}</p>
                    @if ($lead->convertedCompany)
                        <a href="{{ route('admin.crm.companies.show', $lead->convertedCompany) }}" class="block text-sm text-accent">Company: {{ $lead->convertedCompany->name }}</a>
                    @endif
                    @if ($lead->convertedContact)
                        <a href="{{ route('admin.crm.contacts.show', $lead->convertedContact) }}" class="block text-sm text-accent">Contact: {{ $lead->convertedContact->full_name }}</a>
                    @endif
                    @if ($lead->convertedDeal)
                        <a href="{{ route('admin.crm.deals.show', $lead->convertedDeal) }}" class="block text-sm text-accent">Deal: {{ $lead->convertedDeal->title }}</a>
                    @endif
                </section>
            @else
                <section class="admin-card space-y-4">
                    <h2 class="text-lg text-white">Convert Lead</h2>
                    <form action="{{ route('admin.crm.leads.convert', $lead) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs text-muted uppercase">Existing Company (optional)</label>
                            <select name="company_id" class="input">
                                <option value="">Create new from lead company name</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-muted uppercase">New Company Name (if creating)</label>
                            <input type="text" name="company_name" value="{{ $lead->company_name }}" class="input">
                        </div>
                        <label class="flex items-center gap-2 text-sm text-body">
                            <input type="checkbox" name="create_deal" value="1" checked>
                            Also create a Deal
                        </label>
                        <div>
                            <label class="mb-1 block text-xs text-muted uppercase">Deal Title</label>
                            <input type="text" name="deal_title" value="{{ $lead->company_name ? "{$lead->company_name} — {$lead->interested_service}" : $lead->full_name }}" class="input">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-muted uppercase">Deal Value</label>
                            <input type="number" step="0.01" name="deal_value" value="{{ $lead->estimated_budget ?? 0 }}" class="input">
                        </div>
                        <button type="submit" class="btn w-full">Convert Lead<span class="btn__strip"></span></button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
