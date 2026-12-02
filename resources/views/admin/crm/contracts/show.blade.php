@extends('layouts.admin')

@section('title', $contract->title)
@section('heading', "{$contract->title} ({$contract->contract_number})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            <span class="badge {{ $contract->status->badgeClass() }}">{{ $contract->status->label() }}</span>
            <span class="tag">{{ $contract->currency }} {{ number_format((float) $contract->value, 2) }}</span>
        </div>
        <a href="{{ route('admin.crm.contracts.edit', $contract) }}" class="tag border-accent text-accent">Edit</a>
    </div>

    <div class="admin-card space-y-4 text-sm">
        <div class="grid gap-3 sm:grid-cols-3">
            <div><span class="text-muted">Company:</span> <span class="text-white">{{ $contract->company?->name ?? '—' }}</span></div>
            <div><span class="text-muted">Type:</span> <span class="text-white">{{ ucfirst(str_replace('_', ' ', $contract->contract_type)) }}</span></div>
            <div><span class="text-muted">Term:</span> <span class="text-white">{{ $contract->start_date?->format('d M Y') ?? '—' }} → {{ $contract->end_date?->format('d M Y') ?? '—' }}</span></div>
        </div>
        @if ($contract->terms)
            <div class="border-t border-line pt-4">
                <p class="mb-1 text-xs text-muted uppercase">Terms</p>
                <p class="whitespace-pre-line text-body">{{ $contract->terms }}</p>
            </div>
        @endif
    </div>
@endsection
