@extends('layouts.admin')

@section('title', $proposal->title)
@section('heading', "{$proposal->title} ({$proposal->proposal_number})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex gap-2">
            <span class="badge {{ $proposal->status->badgeClass() }}">{{ $proposal->status->label() }}</span>
            <span class="tag">{{ $proposal->currency }} {{ number_format((float) $proposal->estimated_value, 2) }}</span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="tag">Print / PDF</button>
            <a href="{{ route('admin.crm.proposals.edit', $proposal) }}" class="tag">Edit</a>
            <form action="{{ route('admin.crm.proposals.convert-to-project', $proposal) }}" method="POST">
                @csrf
                <button type="submit" class="tag border-accent text-accent">Convert to Project</button>
            </form>
        </div>
    </div>

    <div class="admin-card space-y-6">
        @foreach ([
            'Executive Summary' => $proposal->executive_summary,
            'Scope of Work' => $proposal->scope_of_work,
            'Deliverables' => $proposal->deliverables,
            'Timeline' => $proposal->timeline,
            'Terms & Conditions' => $proposal->terms_conditions,
        ] as $heading => $body)
            @if ($body)
                <div class="border-b border-line pb-4 last:border-0 last:pb-0">
                    <h2 class="mb-2 text-sm font-semibold text-accent uppercase">{{ $heading }}</h2>
                    <p class="whitespace-pre-line text-sm text-body">{{ $body }}</p>
                </div>
            @endif
        @endforeach
    </div>
@endsection
