@extends('layouts.admin')

@section('title', 'Consultation Booking Pages')
@section('heading', 'Consultation Booking Pages')

@section('content')
    <form action="{{ route('admin.crm.booking-pages.store') }}" method="POST" class="admin-card mb-8 space-y-4">
        @csrf
        <h2 class="text-lg text-white">Create Public Booking Page</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <input type="text" name="title" required placeholder="Page Title (e.g. 30-Min Discovery Call)" class="input">
            <input type="text" name="slug" placeholder="Slug (optional, e.g. discovery)" class="input">
            <select name="host_id" required class="input">
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <div><label class="mb-1 block text-xs text-muted uppercase">Duration (mins)</label><input type="number" name="duration_minutes" value="30" min="15" max="180" required class="input"></div>
            <div><label class="mb-1 block text-xs text-muted uppercase">Buffer (mins)</label><input type="number" name="buffer_minutes" value="15" min="0" max="60" required class="input"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="mb-1 block text-xs text-muted uppercase">Start</label><input type="time" name="start_time" value="09:30" required class="input"></div>
                <div><label class="mb-1 block text-xs text-muted uppercase">End</label><input type="time" name="end_time" value="17:30" required class="input"></div>
            </div>
        </div>
        <textarea name="description" rows="2" placeholder="Description shown to visitors…" class="input"></textarea>
        <button type="submit" class="tag border-accent text-accent">+ Create Booking Page</button>
    </form>

    <div class="admin-card mb-8 !p-0">
        <div class="px-6 pt-5"><h2 class="text-lg text-white">Booking Pages</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="admin-table">
                <thead>
                    <tr><th>Title</th><th>Public URL</th><th>Host</th><th>Duration</th><th>Bookings</th><th>Status</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td class="text-white">{{ $page->title }}</td>
                            <td><a href="{{ route('booking.show', $page->slug) }}" target="_blank" class="font-mono text-xs text-accent">/book/{{ $page->slug }}</a></td>
                            <td class="text-muted">{{ $page->host?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $page->duration_minutes }}m</td>
                            <td class="text-white">{{ $page->bookings_count }}</td>
                            <td><span class="badge {{ $page->is_active ? 'badge--on' : 'badge--off' }}">{{ $page->is_active ? 'Active' : 'Paused' }}</span></td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    <form action="{{ route('admin.crm.booking-pages.toggle', $page) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-accent uppercase">{{ $page->is_active ? 'Pause' : 'Enable' }}</button>
                                    </form>
                                    <form action="{{ route('admin.crm.booking-pages.destroy', $page) }}" method="POST" onsubmit="return confirm('Delete booking page?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-muted uppercase hover:text-accent">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-muted">No booking pages yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card !p-0">
        <div class="px-6 pt-5"><h2 class="text-lg text-white">Recent Bookings</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="admin-table">
                <thead>
                    <tr><th>Code</th><th>Guest</th><th>Page</th><th>When</th><th>Lead</th></tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="font-mono text-white">{{ $booking->booking_code }}</td>
                            <td class="text-body">{{ $booking->guest_name }} <span class="block text-xs text-muted">{{ $booking->guest_email }}</span></td>
                            <td class="text-muted">{{ $booking->page?->title }}</td>
                            <td class="text-white">{{ $booking->starts_at->format('d M Y, H:i') }}</td>
                            <td>
                                @if ($booking->lead)
                                    <a href="{{ route('admin.crm.leads.show', $booking->lead) }}" class="text-xs text-accent uppercase">{{ $booking->lead->lead_code }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-muted">No bookings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
