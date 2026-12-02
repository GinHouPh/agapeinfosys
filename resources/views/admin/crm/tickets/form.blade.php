@extends('layouts.admin')

@section('title', 'New Support Ticket')
@section('heading', 'New Support Ticket')

@section('content')
    <form method="POST" action="{{ route('admin.crm.tickets.store') }}" class="admin-card max-w-3xl space-y-6">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-xs text-muted uppercase">Subject *</label><input type="text" name="subject" value="{{ old('subject') }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Category *</label>
                <select name="category" class="input">
                    @foreach (['website_issues', 'application_issues', 'server_issues', 'cloud_services', 'general_inquiry'] as $opt)
                        <option value="{{ $opt }}">{{ ucfirst(str_replace('_', ' ', $opt)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Priority *</label>
                <select name="priority" class="input">
                    @foreach ($priorities as $opt)
                        <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Description *</label><textarea name="description" rows="4" required class="input"></textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">Create Ticket<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.tickets.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
