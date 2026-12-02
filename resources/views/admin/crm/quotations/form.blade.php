@extends('layouts.admin')

@section('title', $quotation->exists ? "Edit {$quotation->quotation_number}" : 'New Quotation')
@section('heading', $quotation->exists ? "Edit Quotation — {$quotation->quotation_number}" : 'New Quotation')

@section('content')
    <form method="POST" action="{{ $quotation->exists ? route('admin.crm.quotations.update', $quotation) : route('admin.crm.quotations.store') }}" class="admin-card max-w-5xl space-y-6">
        @csrf
        @if ($quotation->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $quotation->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contact</label>
                <select name="contact_id" class="input">
                    <option value="">None</option>
                    @foreach ($contacts as $contact)
                        <option value="{{ $contact->id }}" @selected(old('contact_id', $quotation->contact_id) == $contact->id)>{{ $contact->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Deal</label>
                <select name="deal_id" class="input">
                    <option value="">None</option>
                    @foreach ($deals as $deal)
                        <option value="{{ $deal->id }}" @selected(old('deal_id', $quotation->deal_id) == $deal->id)>{{ $deal->deal_code }} — {{ $deal->title }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Quotation Date *</label><input type="date" name="quotation_date" value="{{ old('quotation_date', $quotation->quotation_date?->format('Y-m-d')) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Valid Until</label><input type="date" name="valid_until" value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $quotation->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $quotation->currency ?? 'INR') }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Discount Amount</label><input type="number" step="0.01" name="discount_amount" value="{{ old('discount_amount', $quotation->discount_amount ?? 0) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Payment Terms</label><input type="text" name="payment_terms" value="{{ old('payment_terms', $quotation->payment_terms) }}" class="input"></div>
        </div>

        <div class="border-t border-line pt-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-white uppercase">Line Items</h2>
                <button type="button" id="add-quotation-item" class="tag border-accent text-accent">+ Add Line Item</button>
            </div>
            <div id="quotation-items" class="space-y-3">
                @php
                    $existingItems = old('items', $quotation->items->isNotEmpty() ? $quotation->items->toArray() : [['description' => '', 'quantity' => 1, 'unit_price' => 0, 'tax_rate' => 18]]);
                @endphp
                @foreach ($existingItems as $idx => $item)
                    <div class="grid gap-2 sm:grid-cols-12 items-center item-row">
                        <input type="text" name="items[{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" required placeholder="Description" class="input sm:col-span-5">
                        <input type="number" step="0.01" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required placeholder="Qty" class="input sm:col-span-2">
                        <input type="number" step="0.01" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? 0 }}" required placeholder="Unit Price" class="input sm:col-span-3">
                        <input type="number" step="0.01" name="items[{{ $idx }}][tax_rate]" value="{{ $item['tax_rate'] ?? 18 }}" placeholder="Tax %" class="input sm:col-span-1">
                        <button type="button" class="remove-item text-xs text-muted hover:text-accent sm:col-span-1">Remove</button>
                    </div>
                @endforeach
            </div>
        </div>

        <div><label class="mb-1 block text-xs text-muted uppercase">Notes</label><textarea name="notes" rows="3" class="input">{{ old('notes', $quotation->notes) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $quotation->exists ? 'Save Quotation' : 'Create Quotation' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.quotations.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('quotation-items');
    let index = container.querySelectorAll('.item-row').length;

    document.getElementById('add-quotation-item').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'grid gap-2 sm:grid-cols-12 items-center item-row';
        row.innerHTML = `
            <input type="text" name="items[${index}][description]" required placeholder="Description" class="input sm:col-span-5">
            <input type="number" step="0.01" name="items[${index}][quantity]" value="1" required placeholder="Qty" class="input sm:col-span-2">
            <input type="number" step="0.01" name="items[${index}][unit_price]" value="0" required placeholder="Unit Price" class="input sm:col-span-3">
            <input type="number" step="0.01" name="items[${index}][tax_rate]" value="18" placeholder="Tax %" class="input sm:col-span-1">
            <button type="button" class="remove-item text-xs text-muted hover:text-accent sm:col-span-1">Remove</button>
        `;
        container.appendChild(row);
        index++;
    });

    container.addEventListener('click', e => {
        if (e.target.classList.contains('remove-item') && container.querySelectorAll('.item-row').length > 1) {
            e.target.closest('.item-row').remove();
        }
    });
});
</script>
@endpush
