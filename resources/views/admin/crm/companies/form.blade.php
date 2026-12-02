@extends('layouts.admin')

@section('title', $company->exists ? "Edit {$company->name}" : 'New Company')
@section('heading', $company->exists ? "Edit Company — {$company->company_code}" : 'New Company')

@section('content')
    <form method="POST" action="{{ $company->exists ? route('admin.crm.companies.update', $company) : route('admin.crm.companies.store') }}" class="admin-card max-w-4xl space-y-6">
        @csrf
        @if ($company->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-xs text-muted uppercase">Company Name *</label><input type="text" name="name" value="{{ old('name', $company->name) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Legal Name</label><input type="text" name="legal_name" value="{{ old('legal_name', $company->legal_name) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Industry</label><input type="text" name="industry" value="{{ old('industry', $company->industry) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company Type *</label>
                <select name="company_type" class="input">
                    @foreach (['prospect', 'client', 'partner', 'vendor'] as $opt)
                        <option value="{{ $opt }}" @selected(old('company_type', $company->company_type) === $opt)>{{ ucfirst($opt) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Email</label><input type="email" name="email" value="{{ old('email', $company->email) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Phone</label><input type="text" name="phone" value="{{ old('phone', $company->phone) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Website</label><input type="text" name="website" value="{{ old('website', $company->website) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">GSTIN</label><input type="text" name="gstin" value="{{ old('gstin', $company->gstin) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">City</label><input type="text" name="city" value="{{ old('city', $company->city) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Country</label><input type="text" name="country" value="{{ old('country', $company->country) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    <option value="active" @selected(old('status', $company->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $company->status) === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Account Manager</label>
                <select name="account_manager_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('account_manager_id', $company->account_manager_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Billing Address</label><textarea name="billing_address" rows="2" class="input">{{ old('billing_address', $company->billing_address) }}</textarea></div>
        <div><label class="mb-1 block text-xs text-muted uppercase">Notes</label><textarea name="notes" rows="3" class="input">{{ old('notes', $company->notes) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $company->exists ? 'Save Changes' : 'Create Company' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.companies.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection
