@extends('layouts.app')

@section('title', $page->title.' | Book Consultation')

@section('content')
    <section class="pt-36 pb-24">
        <div class="shell max-w-3xl">
            <span class="eyebrow">Consultation Booking</span>
            <h1 class="!text-4xl sm:!text-5xl">{{ $page->title }}</h1>
            @if ($page->description)
                <p class="mt-4 text-body">{{ $page->description }}</p>
            @endif
            <p class="mt-2 text-xs text-muted">Host: {{ $page->host?->name }} · {{ $page->duration_minutes }} minutes</p>

            @if (session('status'))
                <p class="form-status mt-6" role="status">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p class="form-status mt-6" role="alert">{{ session('error') }}</p>
            @endif

            <div class="admin-card mt-8 space-y-6">
                <form method="GET" action="{{ route('booking.show', $page->slug) }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="mb-1 block text-xs text-muted uppercase">Select Date</label>
                        <input type="date" name="date" value="{{ $selectedDate }}" min="{{ now()->toDateString() }}" class="input">
                    </div>
                    <button type="submit" class="tag border-accent text-accent">Check Availability</button>
                </form>

                <form method="POST" action="{{ route('booking.reserve', $page->slug) }}" class="space-y-4 border-t border-line pt-6">
                    @csrf
                    <div>
                        <label class="mb-2 block text-xs text-muted uppercase">Available Slots for {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('d M Y') }}</label>
                        @if (count($slots) === 0)
                            <p class="text-sm text-muted">No open slots on this date. Please choose another weekday.</p>
                        @else
                            <div class="grid gap-2 sm:grid-cols-4">
                                @foreach ($slots as $slot)
                                    <label class="tag flex cursor-pointer items-center justify-center gap-2 hover:border-accent">
                                        <input type="radio" name="starts_at" value="{{ $slot['start'] }}" required>
                                        <span>{{ $slot['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if (count($slots) > 0)
                        <div class="grid gap-4 sm:grid-cols-2">
                            <input type="text" name="guest_name" value="{{ old('guest_name') }}" required placeholder="Your Name *" class="input">
                            <input type="email" name="guest_email" value="{{ old('guest_email') }}" required placeholder="Email Address *" class="input">
                            <input type="text" name="guest_phone" value="{{ old('guest_phone') }}" placeholder="Phone / WhatsApp" class="input sm:col-span-2">
                        </div>
                        <textarea name="notes" rows="3" placeholder="What would you like to discuss?" class="input">{{ old('notes') }}</textarea>
                        <button type="submit" class="btn">Confirm Booking<span class="btn__strip"></span></button>
                    @endif
                </form>
            </div>
        </div>
    </section>
@endsection
