@extends('layouts.admin')

@section('title', $project->exists ? "Edit {$project->name}" : 'New Client Project')
@section('heading', $project->exists ? "Edit Project — {$project->project_code}" : 'New Client Project')

@section('content')
    <form method="POST" action="{{ $project->exists ? route('admin.crm.projects.update', $project) : route('admin.crm.projects.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($project->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-xs text-muted uppercase">Project Name *</label><input type="text" name="name" value="{{ old('name', $project->name) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $project->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Project Manager</label>
                <select name="manager_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('manager_id', $project->manager_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $project->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Priority *</label>
                <select name="priority" class="input">
                    @foreach ($priorities as $opt)
                        <option value="{{ $opt->value }}" @selected(old('priority', $project->priority?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Start Date</label><input type="date" name="start_date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Deadline</label><input type="date" name="deadline" value="{{ old('deadline', $project->deadline?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Budget *</label><input type="number" step="0.01" name="budget" value="{{ old('budget', $project->budget ?? 0) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $project->currency ?? 'INR') }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Progress (%)</label><input type="number" min="0" max="100" name="progress" value="{{ old('progress', $project->progress ?? 0) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Repository URL</label><input type="url" name="repository_url" value="{{ old('repository_url', $project->repository_url) }}" class="input"></div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $project->description) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $project->exists ? 'Save Project' : 'Create Project' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.projects.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
