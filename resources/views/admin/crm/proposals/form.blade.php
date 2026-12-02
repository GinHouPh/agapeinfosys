@extends('layouts.admin')

@section('title', $proposal->exists ? "Edit {$proposal->proposal_number}" : 'New Proposal')
@section('heading', $proposal->exists ? "Edit Proposal — {$proposal->proposal_number}" : 'New Proposal')

@section('content')
    <form method="POST" action="{{ $proposal->exists ? route('admin.crm.proposals.update', $proposal) : route('admin.crm.proposals.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($proposal->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-xs text-muted uppercase">Proposal Title *</label><input type="text" name="title" value="{{ old('title', $proposal->title) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $proposal->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Deal</label>
                <select name="deal_id" class="input">
                    <option value="">None</option>
                    @foreach ($deals as $deal)
                        <option value="{{ $deal->id }}" @selected(old('deal_id', $proposal->deal_id) == $deal->id)>{{ $deal->deal_code }} — {{ $deal->title }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Estimated Value *</label><input type="number" step="0.01" name="estimated_value" value="{{ old('estimated_value', $proposal->estimated_value ?? 0) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $proposal->currency ?? 'INR') }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $proposal->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Owner</label>
                <select name="owner_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('owner_id', $proposal->owner_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Executive Summary</label><textarea name="executive_summary" rows="3" class="input">{{ old('executive_summary', $proposal->executive_summary) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Scope of Work</label><textarea name="scope_of_work" rows="4" class="input">{{ old('scope_of_work', $proposal->scope_of_work) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Deliverables</label><textarea name="deliverables" rows="3" class="input">{{ old('deliverables', $proposal->deliverables) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Timeline & Milestones</label><textarea name="timeline" rows="3" class="input">{{ old('timeline', $proposal->timeline) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Terms & Conditions</label><textarea name="terms_conditions" rows="3" class="input">{{ old('terms_conditions', $proposal->terms_conditions) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $proposal->exists ? 'Save Proposal' : 'Create Proposal' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.proposals.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
