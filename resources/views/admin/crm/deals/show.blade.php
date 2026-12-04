@extends('layouts.admin')

@section('title', $deal->title)
@section('heading', "{$deal->title} ({$deal->deal_code})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <span class="badge {{ $deal->stage->badgeClass() }}">{{ $deal->stage->label() }}</span>
            <span class="badge {{ $deal->status->badgeClass() }}">{{ $deal->status->label() }}</span>
            <span class="tag">{{ $deal->currency }} {{ number_format((float) $deal->value, 2) }} ({{ $deal->probability }}%)</span>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.crm.quotations.create', ['deal_id' => $deal->id, 'company_id' => $deal->company_id, 'contact_id' => $deal->contact_id]) }}" class="tag">+ Quotation</a>
            <a href="{{ route('admin.crm.proposals.create', ['deal_id' => $deal->id, 'company_id' => $deal->company_id, 'contact_id' => $deal->contact_id]) }}" class="tag">+ Proposal</a>
            <a href="{{ route('admin.crm.deals.edit', $deal) }}" class="tag border-accent text-accent">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="admin-card space-y-3 text-sm">
            <h2 class="text-lg text-white">Deal Summary</h2>
            <div><span class="text-muted">Company:</span> <span class="text-white">{{ $deal->company?->name ?? '—' }}</span></div>
            <div><span class="text-muted">Contact:</span> <span class="text-white">{{ $deal->contact?->full_name ?? '—' }}</span></div>
            <div><span class="text-muted">Weighted Value:</span> <span class="text-white">{{ $deal->currency }} {{ number_format($deal->weighted_value, 2) }}</span></div>
            <div><span class="text-muted">Owner:</span> <span class="text-white">{{ $deal->owner?->name ?? '—' }}</span></div>
            <div><span class="text-muted">Expected Close:</span> <span class="text-white">{{ $deal->expected_close_date?->format('d M Y') ?? '—' }}</span></div>

            <form action="{{ route('admin.crm.deals.stage', $deal) }}" method="POST" class="border-t border-line pt-4 space-y-2">
                @csrf @method('PATCH')
                <label class="block text-xs text-muted uppercase">Move Stage</label>
                <select name="stage" class="input">
                    @foreach ($stages as $opt)
                        <option value="{{ $opt->value }}" @selected($deal->stage === $opt)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="tag border-accent text-accent w-full">Update Stage</button>
            </form>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="admin-card">
                <h2 class="mb-3 text-lg text-white">Quotations & Proposals</h2>
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <p class="mb-2 text-xs text-muted uppercase">Quotations ({{ $deal->quotations->count() }})</p>
                        @forelse ($deal->quotations as $quotation)
                            <a href="{{ route('admin.crm.quotations.show', $quotation) }}" class="block text-white hover:text-accent">{{ $quotation->quotation_number }} · {{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</a>
                        @empty
                            <p class="text-muted">None</p>
                        @endforelse
                    </div>
                    <div>
                        <p class="mb-2 text-xs text-muted uppercase">Proposals ({{ $deal->proposals->count() }})</p>
                        @forelse ($deal->proposals as $proposal)
                            <a href="{{ route('admin.crm.proposals.show', $proposal) }}" class="block text-white hover:text-accent">{{ $proposal->proposal_number }} · {{ $proposal->title }}</a>
                        @empty
                            <p class="text-muted">None</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="mb-3 text-lg text-white">Linked Projects ({{ $deal->projects->count() }})</h2>
                @forelse ($deal->projects as $project)
                    <a href="{{ route('admin.crm.projects.show', $project) }}" class="block text-sm text-accent">{{ $project->project_code }} — {{ $project->name }} ({{ $project->progress }}%)</a>
                @empty
                    <p class="text-sm text-muted">No projects yet. Marking this deal Won can auto-create a project.</p>
                @endforelse
            </section>

            @include('admin.crm.partials.notes-and-sla', ['subject' => $deal, 'kind' => 'deal', 'showStatusHistory' => true])
        </div>
    </div>
@endsection
