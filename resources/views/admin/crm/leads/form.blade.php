@extends('layouts.admin')

@section('title', $lead->exists ? "Edit {$lead->full_name}" : 'New Lead')
@section('heading', $lead->exists ? "Edit Lead — {$lead->lead_code}" : 'New Lead')

@section('content')
    <form method="POST" action="{{ $lead->exists ? route('admin.crm.leads.update', $lead) : route('admin.crm.leads.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($lead->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name', $lead->first_name) }}" required class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Last Name</label>
                <input type="text" name="last_name" value="{{ old('last_name', $lead->last_name) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company Name</label>
                <input type="text" name="company_name" value="{{ old('company_name', $lead->company_name) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Designation</label>
                <input type="text" name="designation" value="{{ old('designation', $lead->designation) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Email</label>
                <input type="email" name="email" value="{{ old('email', $lead->email) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $lead->phone) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">WhatsApp</label>
                <input type="text" name="whatsapp" value="{{ old('whatsapp', $lead->whatsapp) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Industry</label>
                <input type="text" name="industry" value="{{ old('industry', $lead->industry) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Source *</label>
                <input type="text" name="source" value="{{ old('source', $lead->source) }}" required class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Interested Service</label>
                <input type="text" name="interested_service" value="{{ old('interested_service', $lead->interested_service) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Estimated Budget</label>
                <input type="number" step="0.01" name="estimated_budget" value="{{ old('estimated_budget', $lead->estimated_budget) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Lead Score (0-100)</label>
                <input type="number" min="0" max="100" name="score" value="{{ old('score', $lead->score ?? 0) }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $lead->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Priority *</label>
                <select name="priority" class="input">
                    @foreach ($priorities as $opt)
                        <option value="{{ $opt->value }}" @selected(old('priority', $lead->priority?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Assigned To</label>
                <select name="assigned_to" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assigned_to', $lead->assigned_to) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Campaign</label>
                <select name="campaign_id" class="input">
                    <option value="">None</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}" @selected(old('campaign_id', $lead->campaign_id) == $campaign->id)>{{ $campaign->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Requirements</label>
            <textarea name="requirements" rows="3" class="input">{{ old('requirements', $lead->requirements) }}</textarea>
        </div>

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Internal Notes</label>
            <textarea name="notes" rows="3" class="input">{{ old('notes', $lead->notes) }}</textarea>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $lead->exists ? 'Save Changes' : 'Create Lead' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.leads.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
