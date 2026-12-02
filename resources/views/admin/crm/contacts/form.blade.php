@extends('layouts.admin')

@section('title', $contact->exists ? "Edit {$contact->full_name}" : 'New Contact')
@section('heading', $contact->exists ? "Edit Contact — {$contact->contact_code}" : 'New Contact')

@section('content')
    <form method="POST" action="{{ $contact->exists ? route('admin.crm.contacts.update', $contact) : route('admin.crm.contacts.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($contact->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-xs text-muted uppercase">First Name *</label><input type="text" name="first_name" value="{{ old('first_name', $contact->first_name) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Last Name</label><input type="text" name="last_name" value="{{ old('last_name', $contact->last_name) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $contact->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Designation</label><input type="text" name="designation" value="{{ old('designation', $contact->designation) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Email</label><input type="email" name="email" value="{{ old('email', $contact->email) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Phone</label><input type="text" name="phone" value="{{ old('phone', $contact->phone) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">WhatsApp</label><input type="text" name="whatsapp" value="{{ old('whatsapp', $contact->whatsapp) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contact Type *</label>
                <select name="contact_type" class="input">
                    @foreach (['client', 'prospect', 'decision_maker', 'partner'] as $opt)
                        <option value="{{ $opt }}" @selected(old('contact_type', $contact->contact_type) === $opt)>{{ ucfirst(str_replace('_', ' ', $opt)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    <option value="active" @selected(old('status', $contact->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $contact->status) === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Assigned To</label>
                <select name="assigned_to" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assigned_to', $contact->assigned_to) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-body">
            <input type="checkbox" name="is_decision_maker" value="1" @checked(old('is_decision_maker', $contact->is_decision_maker))>
            Decision Maker
        </label>

        <div><label class="mb-1 block text-xs text-muted uppercase">Notes</label><textarea name="notes" rows="3" class="input">{{ old('notes', $contact->notes) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $contact->exists ? 'Save Changes' : 'Create Contact' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.contacts.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
