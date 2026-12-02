@extends('layouts.app')

@section('title', 'My Projects')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'My Projects',
        'lead' => 'Track active engagements, milestones and delivery progress.',
    ])

    <div class="grid gap-6 lg:grid-cols-2">
        @forelse ($projects as $project)
            <section class="admin-card space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl text-white">{{ $project->name }}</h2>
                        <p class="font-mono text-xs text-muted">{{ $project->project_code }}</p>
                    </div>
                    <span class="badge {{ $project->status->badgeClass() }}">{{ $project->status->label() }}</span>
                </div>

                <div>
                    <div class="mb-1 flex justify-between text-xs text-muted">
                        <span>Progress</span>
                        <span class="text-white">{{ $project->progress }}%</span>
                    </div>
                    <div class="h-2 w-full rounded bg-ink">
                        <div class="h-2 rounded bg-accent" style="width: {{ $project->progress }}%"></div>
                    </div>
                </div>

                <div class="grid gap-2 text-xs text-muted sm:grid-cols-2">
                    <div>Manager: <span class="text-white">{{ $project->manager?->name ?? '—' }}</span></div>
                    <div>Deadline: <span class="text-white">{{ $project->deadline?->format('d M Y') ?? '—' }}</span></div>
                </div>

                @if ($project->milestones->isNotEmpty())
                    <div class="border-t border-line pt-3">
                        <p class="mb-2 text-xs text-muted uppercase">Milestones</p>
                        <ul class="space-y-1 text-xs">
                            @foreach ($project->milestones as $milestone)
                                <li class="flex justify-between">
                                    <span class="text-body">{{ $milestone->title }}</span>
                                    <span class="text-muted">{{ ucfirst(str_replace('_', ' ', $milestone->status)) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @empty
            <div class="admin-card lg:col-span-2 text-center text-muted py-10">No projects linked to your account yet.</div>
        @endforelse
    </div>

    {{ $projects->links('partials.pagination') }}
    </div>
@endsection
