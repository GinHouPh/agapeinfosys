@extends('layouts.admin')

@section('title', 'CRM Activities')
@section('heading', 'Activities & Tasks')

@section('content')
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" action="{{ route('admin.crm.activities.index') }}" class="flex flex-wrap gap-2">
            <select name="type" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All types</option>
                @foreach ($types as $opt)
                    <option value="{{ $opt->value }}" @selected($type === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <label class="tag flex items-center gap-2">
                <input type="checkbox" name="mine" value="1" @checked($mine)> My Activities
            </label>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
    </div>

    <form action="{{ route('admin.crm.activities.store') }}" method="POST" class="admin-card mb-6 grid gap-3 sm:grid-cols-6">
        @csrf
        <input type="text" name="subject" required placeholder="Activity subject…" class="input sm:col-span-2">
        <select name="type" class="input">
            @foreach ($types as $opt)
                <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
            @endforeach
        </select>
        <select name="priority" class="input">
            @foreach ($priorities as $opt)
                <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
            @endforeach
        </select>
        <input type="hidden" name="status" value="not_started">
        <input type="datetime-local" name="due_at" class="input">
        <button type="submit" class="tag border-accent text-accent">+ Add Activity</button>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Priority</th>
                        <th>Due</th>
                        <th>Assigned</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="text-white">{{ $activity->subject }}</td>
                            <td class="text-muted">{{ $activity->type->label() }}</td>
                            <td><span class="badge {{ $activity->priority->badgeClass() }}">{{ $activity->priority->label() }}</span></td>
                            <td class="text-muted">{{ $activity->due_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="text-muted">{{ $activity->assignee?->name ?? 'Unassigned' }}</td>
                            <td><span class="badge {{ $activity->status->badgeClass() }}">{{ $activity->status->label() }}</span></td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    @if ($activity->status->value !== 'completed')
                                        <form action="{{ route('admin.crm.activities.complete', $activity) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-xs text-accent uppercase">Complete</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.crm.activities.destroy', $activity) }}" method="POST" onsubmit="return confirm('Delete activity?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-muted uppercase hover:text-accent">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No activities found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $activities->links('partials.pagination') }}
@endsection
