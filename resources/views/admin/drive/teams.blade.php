@extends('layouts.admin')

@section('title', 'Team Drives')
@section('heading', 'Team Drives & Storage Quotas')

@section('content')
    @if (auth()->user()->is_admin || auth()->user()->hasPermission('drive.teams.manage'))
        <form method="POST" action="{{ route('admin.drive.teams.store') }}" class="admin-card mb-6 space-y-4">
            @csrf
            <h2 class="text-lg text-white">Create Team Drive</h2>
            <div class="grid gap-3 sm:grid-cols-4">
                <input type="text" name="name" required placeholder="Team name (e.g. Design Team)" class="input sm:col-span-2">
                <input type="number" name="quota_mb" value="5120" min="100" placeholder="Quota (MB)" class="input">
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="is_public" value="1">
                    Site-wide read access
                </label>
            </div>
            <button type="submit" class="tag border-accent text-accent">+ Create Team Drive</button>
        </form>
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        @forelse ($teams as $team)
            <div class="admin-card space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <a href="{{ route('admin.drive.index', ['team' => $team->id]) }}" class="text-lg font-medium text-white hover:text-accent">
                            {{ $team->name }}
                        </a>
                        <p class="text-xs text-muted">
                            Owner: {{ $team->owner?->name ?? '—' }}
                            @if ($team->is_public)
                                · <span class="text-accent">Public Read</span>
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('admin.drive.index', ['team' => $team->id]) }}" class="tag border-accent text-accent">Open</a>
                </div>

                <div>
                    <div class="flex justify-between text-xs text-muted mb-1">
                        <span>Storage Used</span>
                        <span>{{ number_format($team->storage_used_bytes / 1048576, 1) }} / {{ number_format($team->quota_bytes / 1048576, 0) }} MB ({{ $team->usagePercent() }}%)</span>
                    </div>
                    <div class="h-2 w-full rounded bg-white/10 overflow-hidden">
                        <div class="h-full bg-accent" style="width: {{ $team->usagePercent() }}%"></div>
                    </div>
                </div>

                @if (auth()->user()->is_admin || auth()->user()->hasPermission('drive.quotas.manage'))
                    <form method="POST" action="{{ route('admin.drive.teams.quota', $team) }}" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <input type="number" name="quota_mb" value="{{ (int) round($team->quota_bytes / 1048576) }}" min="100" class="input !w-32 !py-1 text-xs">
                        <button type="submit" class="tag text-xs">Update Quota (MB)</button>
                    </form>
                @endif

                <div class="border-t border-white/10 pt-3 space-y-2">
                    <h3 class="text-xs uppercase tracking-wider text-muted">Members ({{ $team->members->count() }})</h3>
                    <div class="space-y-1.5">
                        @foreach ($team->members as $member)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-white">{{ $member->user?->name }} <span class="text-xs text-muted">({{ $member->role->label() }})</span></span>
                                @if ($member->user_id !== $team->owner_id)
                                    <form method="POST" action="{{ route('admin.drive.teams.members.remove', [$team, $member]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-red-400 uppercase">Remove</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('admin.drive.teams.members.add', $team) }}" class="flex flex-wrap gap-2 pt-2">
                        @csrf
                        <select name="user_id" required class="input !w-auto flex-1 !py-1 text-xs">
                            <option value="">Add user...</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                        <select name="role" class="input !w-auto !py-1 text-xs">
                            <option value="member">Member</option>
                            <option value="admin">Admin</option>
                            <option value="viewer">Viewer</option>
                        </select>
                        <button type="submit" class="tag text-xs">Add</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="admin-card col-span-full text-center text-muted py-10">
                No shared team drives yet.
            </div>
        @endforelse
    </div>
@endsection
