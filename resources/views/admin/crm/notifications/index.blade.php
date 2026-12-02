@extends('layouts.admin')

@section('title', 'CRM Notifications')
@section('heading', 'CRM Notifications')

@section('content')
    <div class="mb-6 flex justify-end">
        <form action="{{ route('admin.crm.notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="tag border-accent text-accent">Mark All as Read</button>
        </form>
    </div>

    <div class="admin-card space-y-3">
        @forelse ($notifications as $notification)
            <div class="flex items-center justify-between border-b border-line pb-3 last:border-0 last:pb-0">
                <div>
                    <p class="text-sm {{ $notification->read_at ? 'text-muted' : 'text-white font-semibold' }}">{{ $notification->title }}</p>
                    @if ($notification->body)
                        <p class="text-xs text-muted">{{ $notification->body }}</p>
                    @endif
                    <p class="text-[11px] text-muted">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                <form action="{{ route('admin.crm.notifications.read', $notification) }}" method="POST">
                    @csrf
                    <button type="submit" class="tag">{{ $notification->action_url ? 'Open' : 'Mark Read' }}</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-muted">No notifications yet.</p>
        @endforelse
    </div>

    {{ $notifications->links('partials.pagination') }}
@endsection
