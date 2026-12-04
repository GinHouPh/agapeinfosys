@extends('layouts.admin')

@section('title', 'Journal Entries')
@section('heading', 'Journal Entries')

@section('content')
    <section class="admin-card mb-6">
        <h2 class="mb-4 text-base text-white">New Journal Entry</h2>
        <form method="POST" action="{{ route('admin.erp.accounting.journal-entries.store') }}" class="space-y-4">
            @csrf
            <div class="grid gap-3 sm:grid-cols-3">
                <select name="company_id" class="input" required>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="posting_date" value="{{ now()->toDateString() }}" class="input" required>
                <input type="text" name="reference_number" placeholder="Reference No" class="input">
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded border border-line p-3 space-y-2">
                    <p class="text-xs text-muted uppercase">Line 1 (Debit)</p>
                    <select name="lines[0][account_id]" class="input" required>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="lines[0][debit]" placeholder="Debit Amount" class="input" required>
                    <input type="hidden" name="lines[0][credit]" value="0">
                </div>
                <div class="rounded border border-line p-3 space-y-2">
                    <p class="text-xs text-muted uppercase">Line 2 (Credit)</p>
                    <select name="lines[1][account_id]" class="input" required>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="lines[1][debit]" value="0">
                    <input type="number" step="0.01" name="lines[1][credit]" placeholder="Credit Amount" class="input" required>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm text-body">
                    <input type="checkbox" name="submit_now" value="1" checked> Submit & Post to GL immediately
                </label>
                <button type="submit" class="btn">Save Journal Entry<span class="btn__strip"></span></button>
            </div>
        </form>
    </section>

    <section class="admin-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted uppercase">
                <tr>
                    <th class="py-2 pr-3">Number</th>
                    <th class="py-2 pr-3">Date</th>
                    <th class="py-2 pr-3 text-right">Debit</th>
                    <th class="py-2 pr-3 text-right">Credit</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($entries as $je)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-white">{{ $je->entry_number }}</td>
                        <td class="py-2 pr-3 text-muted">{{ $je->posting_date->format('Y-m-d') }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $je->total_debit, 2) }}</td>
                        <td class="py-2 pr-3 text-right font-mono text-white">{{ number_format((float) $je->total_credit, 2) }}</td>
                        <td class="py-2 pr-3"><span class="badge {{ $je->status->badgeClass() }}">{{ $je->status->label() }}</span></td>
                        <td class="py-2 text-right">
                            @if ($je->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.erp.accounting.journal-entries.submit', $je) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag border-accent text-accent">Submit</button>
                                </form>
                            @elseif ($je->status->value === 'submitted')
                                <form method="POST" action="{{ route('admin.erp.accounting.journal-entries.cancel', $je) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="tag">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $entries->links() }}</div>
    </section>
@endsection
