@extends('layouts.admin')

@section('title', 'CRM Client Projects')
@section('heading', 'Client Projects')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.crm.projects.index') }}" class="flex gap-2">
            <select name="status" class="input !w-auto !border-b-0 !bg-ink !px-4 !py-2.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="tag hover:border-accent hover:text-accent">Filter</button>
        </form>
        <a href="{{ route('admin.crm.projects.create') }}" class="tag border-accent text-accent">+ New Project</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Company</th>
                        <th>Manager</th>
                        <th>Deadline</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                        <tr>
                            <td>
                                <a href="{{ route('admin.crm.projects.show', $project) }}" class="text-white hover:text-accent">{{ $project->name }}</a>
                                <span class="block font-mono text-xs text-muted">{{ $project->project_code }}</span>
                            </td>
                            <td class="text-muted">{{ $project->company?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $project->manager?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $project->deadline?->format('d M Y') ?? '—' }}</td>
                            <td class="text-white">{{ $project->progress }}%</td>
                            <td><span class="badge {{ $project->status->badgeClass() }}">{{ $project->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.crm.projects.show', $project) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-muted">No client projects yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $projects->links('partials.pagination') }}
@endsection
