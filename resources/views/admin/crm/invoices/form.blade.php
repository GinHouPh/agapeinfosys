@extends('layouts.admin')

@section('title', $invoice->exists ? "Edit {$invoice->invoice_number}" : 'New Invoice')
@section('heading', $invoice->exists ? "Edit Invoice — {$invoice->invoice_number}" : 'New Invoice')

@section('content')
    <form method="POST" action="{{ $invoice->exists ? route('admin.crm.invoices.update', $invoice) : route('admin.crm.invoices.store') }}" class="admin-card max-w-5xl space-y-6">
        @csrf
        @if ($invoice->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $invoice->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contact</label>
                <select name="contact_id" class="input">
                    <option value="">None</option>
                    @foreach ($contacts as $contact)
                        <option value="{{ $contact->id }}" @selected(old('contact_id', $invoice->contact_id) == $contact->id)>{{ $contact->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Project</label>
                <select name="project_id" class="input">
                    <option value="">None</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id', $invoice->project_id) == $project->id)>{{ $project->project_code }} — {{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Invoice Date *</label><input type="date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Due Date</label><input type="date" name="due_date" value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}" class="input"></div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $opt)
                        <option value="{{ $opt->value }}" @selected(old('status', $invoice->status?->value) === $opt->value)>{{ $opt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Currency *</label><input type="text" name="currency" value="{{ old('currency', $invoice->currency ?? 'INR') }}" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Discount Amount</label><input type="number" step="0.01" name="discount_amount" value="{{ old('discount_amount', $invoice->discount_amount ?? 0) }}" class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Payment Terms</label><input type="text" name="payment_terms" value="{{ old('payment_terms', $invoice->payment_terms) }}" class="input"></div>
        </div>

        <div class="border-t border-line pt-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-white uppercase">Line Items</h2>
                <button type="button" id="add-invoice-item" class="tag border-accent text-accent">+ Add Line Item</button>
            </div>
            <div id="invoice-items" class="space-y-3">
                @php
                    $existingItems = old('items', $invoice->items->isNotEmpty() ? $invoice->items->toArray() : [['description' => '', 'quantity' => 1, 'unit_price' => 0, 'tax_rate' => 18]]);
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

        <div><label class="mb-1 block text-xs text-muted uppercase">Notes</label><textarea name="notes" rows="3" class="input">{{ old('notes', $invoice->notes) }}</textarea></div>

        <div class="flex gap-3">
            <button type="submit" class="btn">{{ $invoice->exists ? 'Save Invoice' : 'Create Invoice' }}<span class="btn__strip"></span></button>
            <a href="{{ route('admin.crm.invoices.index') }}" class="tag">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('invoice-items');
    let index = container.querySelectorAll('.item-row').length;

    document.getElementById('add-invoice-item').addEventListener('click', () => {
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
