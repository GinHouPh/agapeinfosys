@extends('layouts.admin')

@section('title', $project->name)
@section('heading', "{$project->name} ({$project->project_code})")

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            <span class="badge {{ $project->status->badgeClass() }}">{{ $project->status->label() }}</span>
            <span class="tag">Progress: {{ $project->progress }}%</span>
            <span class="tag">{{ $project->currency }} {{ number_format((float) $project->budget, 2) }}</span>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.crm.invoices.create', ['project_id' => $project->id, 'company_id' => $project->company_id]) }}" class="tag">+ Invoice</a>
            <a href="{{ route('admin.crm.projects.edit', $project) }}" class="tag border-accent text-accent">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="admin-card space-y-4">
            <h2 class="text-lg text-white">Tasks ({{ $project->tasks->count() }})</h2>
            <form action="{{ route('admin.crm.projects.tasks.store', $project) }}" method="POST" class="grid gap-2 sm:grid-cols-4">
                @csrf
                <input type="text" name="title" required placeholder="New task…" class="input sm:col-span-2">
                <select name="priority" class="input">
                    @foreach ($priorities as $opt)
                        <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="tag border-accent text-accent">+ Add</button>
            </form>

            <ul class="space-y-2 text-sm">
                @forelse ($project->tasks as $task)
                    <li class="flex items-center justify-between border-b border-line pb-2 last:border-0">
                        <div>
                            <span class="text-white">{{ $task->title }}</span>
                            <span class="block text-xs text-muted">{{ $task->priority->label() }} · {{ $task->assignee?->name ?? 'Unassigned' }}</span>
                        </div>
                        <form action="{{ route('admin.crm.projects.tasks.status', [$project, $task]) }}" method="POST">
                            @csrf @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="input !w-auto !py-1 text-xs">
                                @foreach ($taskStatuses as $opt)
                                    <option value="{{ $opt->value }}" @selected($task->status === $opt)>{{ $opt->label() }}</option>
                                @endforeach
                            </select>
                        </form>
                    </li>
                @empty
                    <li class="text-muted">No tasks yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-lg text-white">Milestones ({{ $project->milestones->count() }})</h2>
            <form action="{{ route('admin.crm.projects.milestones.store', $project) }}" method="POST" class="grid gap-2 sm:grid-cols-4">
                @csrf
                <input type="text" name="title" required placeholder="Milestone…" class="input sm:col-span-2">
                <input type="number" step="0.01" name="amount" placeholder="Amount" class="input">
                <input type="hidden" name="status" value="pending">
                <button type="submit" class="tag border-accent text-accent">+ Add</button>
            </form>

            <ul class="space-y-2 text-sm">
                @forelse ($project->milestones as $milestone)
                    <li class="flex items-center justify-between border-b border-line pb-2 last:border-0">
                        <div>
                            <span class="text-white">{{ $milestone->title }}</span>
                            <span class="block text-xs text-muted">{{ $project->currency }} {{ number_format((float) $milestone->amount, 2) }}</span>
                        </div>
                        <form action="{{ route('admin.crm.projects.milestones.status', [$project, $milestone]) }}" method="POST">
                            @csrf @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="input !w-auto !py-1 text-xs">
                                @foreach (['pending', 'in_progress', 'completed'] as $opt)
                                    <option value="{{ $opt }}" @selected($milestone->status === $opt)>{{ ucfirst(str_replace('_', ' ', $opt)) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </li>
                @empty
                    <li class="text-muted">No milestones yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
