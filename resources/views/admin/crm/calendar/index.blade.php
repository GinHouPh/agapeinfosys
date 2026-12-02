@extends('layouts.admin')

@section('title', 'CRM Calendar')
@section('heading', 'Calendar — '.$currentMonth->format('F Y'))

@section('content')
    <div class="mb-6 flex items-center justify-between gap-4">
        <div class="flex gap-2">
            <a href="{{ route('admin.crm.calendar.index', ['month' => $currentMonth->copy()->subMonth()->format('Y-m')]) }}" class="tag">← Prev</a>
            <a href="{{ route('admin.crm.calendar.index', ['month' => now()->format('Y-m')]) }}" class="tag">Today</a>
            <a href="{{ route('admin.crm.calendar.index', ['month' => $currentMonth->copy()->addMonth()->format('Y-m')]) }}" class="tag">Next →</a>
        </div>
        <a href="{{ route('admin.crm.activities.index') }}" class="tag border-accent text-accent">Manage Activities</a>
    </div>

    <div class="admin-card !p-3">
        <div class="grid grid-cols-7 gap-2 border-b border-line pb-2 text-center text-xs text-muted uppercase">
            <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
        </div>
        <div class="mt-2 grid grid-cols-7 gap-2">
            @for ($day = $start->copy(); $day->lte($end); $day->addDay())
                @php
                    $key = $day->format('Y-m-d');
                    $dayEvents = $eventsByDate->get($key, collect());
                @endphp
                <div class="min-h-[96px] rounded border border-line bg-ink p-2 {{ $day->month !== $currentMonth->month ? 'opacity-45' : '' }}">
                    <div class="mb-1 text-xs font-medium {{ $day->isToday() ? 'text-accent' : 'text-muted' }}">{{ $day->format('j') }}</div>
                    <div class="space-y-1">
                        @foreach ($dayEvents->take(3) as $event)
                            <div class="truncate rounded bg-surface px-1.5 py-0.5 text-[11px] text-white" title="{{ $event->subject }}">
                                {{ $event->type->label() }}: {{ $event->subject }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endfor
        </div>
    </div>
@endsection
