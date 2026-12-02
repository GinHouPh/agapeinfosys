@extends('layouts.admin')

@section('title', $deal->exists ? "Edit {$deal->title}" : 'New Deal')
@section('heading', $deal->exists ? "Edit Deal — {$deal->deal_code}" : 'New Deal')

@section('content')
    <form method="POST" action="{{ $deal->exists ? route('admin.crm.deals.update', $deal) : route('admin.crm.deals.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($deal->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-xs text-muted uppercase">Deal Title *</label><input type="text" name="title" value="{{ old('title', $deal->title) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $deal->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contact</label>
                <select name="contact_id" class="input">
                    <option value="">None</option>
                    @foreach ($contacts as $contact)
                        <option value="{{ $contact->id }}" @selected(old('contact_id', $deal->contact_id) == $contact->id)>{{ $contact->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Service</label>
                <select name="service_id" class="input">
                    <option value="">None</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected(old('service_id', $deal->service_id) == $service->id)>{{ $service->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Stage *</label>
                <select name="stage" class="input">
                    @foreach ($stages as $opt)
                        <option value="{{ $opt->value }}" @selected(old('stage', $deal->stage?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Deal Value *</label><input type="number" step="0.01" name="value" value="{{ old('value', $deal->value ?? 0) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $deal->currency ?? 'INR') }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Probability (%)</label><input type="number" min="0" max="100" name="probability" value="{{ old('probability', $deal->probability ?? 10) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Expected Close Date</label><input type="date" name="expected_close_date" value="{{ old('expected_close_date', $deal->expected_close_date?->format('Y-m-d')) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Priority *</label>
                <select name="priority" class="input">
                    @foreach ($priorities as $opt)
                        <option value="{{ $opt->value }}" @selected(old('priority', $deal->priority?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Owner</label>
                <select name="owner_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('owner_id', $deal->owner_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $deal->description) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Notes</label><textarea name="notes" rows="2" class="input">{{ old('notes', $deal->notes) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $deal->exists ? 'Save Changes' : 'Create Deal' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.deals.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
