@extends('layouts.admin')

@section('title', 'Import CRM Data')
@section('heading', 'CSV Data Import')

@section('content')
    <div class="admin-card max-w-2xl space-y-6">
        <p class="text-sm text-body">
            Upload a CSV file with columns like <code class="text-accent">first_name, last_name, email, phone, company_name, source, interested_service</code>. Duplicate emails are automatically skipped.
        </p>

        <form action="{{ route('admin.crm.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Target Module *</label>
                <select name="target_type" class="input">
                    <option value="leads">Leads</option>
                    <option value="contacts">Contacts</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">CSV File *</label>
                <input type="file" name="file" accept=".csv,.txt" required class="input">
            </div>
            <button type="submit" class="btn">Run CSV Import<span class="btn__strip"></span></button>
        </form>
    </div>
@endsection
