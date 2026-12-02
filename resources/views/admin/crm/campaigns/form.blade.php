@extends('layouts.admin')

@section('title', $campaign->exists ? "Edit {$campaign->name}" : 'New Campaign')
@section('heading', $campaign->exists ? "Edit Campaign" : 'New Campaign')

@section('content')
    <form method="POST" action="{{ $campaign->exists ? route('admin.crm.campaigns.update', $campaign) : route('admin.crm.campaigns.store') }}" class="admin-card max-w-3xl space-y-6">
        @csrf
        @if ($campaign->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-xs text-muted uppercase">Campaign Name *</label><input type="text" name="name" value="{{ old('name', $campaign->name) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Code *</label><input type="text" name="code" value="{{ old('code', $campaign->code) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Type *</label><input type="text" name="type" value="{{ old('type', $campaign->type) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach (['draft', 'active', 'paused', 'completed'] as $opt)
                        <option value="{{ $opt }}" @selected(old('status', $campaign->status) === $opt)>{{ ucfirst($opt) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Budget *</label><input type="number" step="0.01" name="budget" value="{{ old('budget', $campaign->budget) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Owner</label>
                <select name="owner_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('owner_id', $campaign->owner_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Start Date</label><input type="date" name="start_date" value="{{ old('start_date', $campaign->start_date?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">End Date</label><input type="date" name="end_date" value="{{ old('end_date', $campaign->end_date?->format('Y-m-d')) }}" class="input"></div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $campaign->description) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $campaign->exists ? 'Save Changes' : 'Create Campaign' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.campaigns.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
