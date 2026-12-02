@extends('layouts.admin')

@section('title', $contract->exists ? "Edit {$contract->contract_number}" : 'New Contract')
@section('heading', $contract->exists ? "Edit Contract — {$contract->contract_number}" : 'New Contract')

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $contract->exists ? route('admin.crm.contracts.update', $contract) : route('admin.crm.contracts.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($contract->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-xs text-muted uppercase">Contract Title *</label><input type="text" name="title" value="{{ old('title', $contract->title) }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $contract->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contract Type *</label>
                <select name="contract_type" class="input">
                    @foreach (['service_agreement', 'development_agreement', 'maintenance', 'support', 'consultancy', 'nda', 'sla'] as $opt)
                        <option value="{{ $opt }}" @selected(old('contract_type', $contract->contract_type) === $opt)>{{ ucfirst(str_replace('_', ' ', $opt)) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Start Date</label><input type="date" name="start_date" value="{{ old('start_date', $contract->start_date?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">End Date</label><input type="date" name="end_date" value="{{ old('end_date', $contract->end_date?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Value *</label><input type="number" step="0.01" name="value" value="{{ old('value', $contract->value ?? 0) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $contract->currency ?? 'INR') }}" required class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $contract->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Attachment (PDF/Doc)</label><input type="file" name="document" class="input"></div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Terms</label><textarea name="terms" rows="4" class="input">{{ old('terms', $contract->terms) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $contract->exists ? 'Save Contract' : 'Create Contract' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.contracts.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
