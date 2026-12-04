@extends('layouts.admin')

@section('title', 'Teams & Agents')
@section('heading', 'Support Teams & Agent Availability')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="admin-card space-y-4">
            <h2 class="text-base text-white">Agent Availability</h2>
            <div class="space-y-3">
                @foreach ($users as $user)
                    @php
                        $agent = $agents->get($user->id);
                        $current = $agent?->availability ?? \App\Enums\HelpDesk\HdAgentAvailability::Active;
                    @endphp
                    <form method="POST" action="{{ route('admin.helpdesk.agents.availability', $user) }}" class="flex flex-wrap items-center justify-between gap-2 rounded border border-line p-3">
                        @csrf
                        <div>
                            <p class="text-sm text-white">{{ $user->name }}</p>
                            <p class="text-xs text-muted">{{ $user->email }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge {{ $current->badgeClass() }}">{{ $current->label() }}</span>
                            <select name="availability" class="input !w-auto !py-1 text-xs">
                                @foreach ($availabilities as $av)
                                    <option value="{{ $av->value }}" @selected($current === $av)>{{ $av->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="tag !py-1 border-accent text-accent">Set</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="space-y-6">
            <form method="POST" action="{{ route('admin.helpdesk.teams.store') }}" class="admin-card space-y-3">
                @csrf
                <h2 class="text-base text-white">Create Support Team</h2>
                <input type="text" name="name" required placeholder="Team name *" class="input">
                <input type="text" name="description" placeholder="Description" class="input">
                <select name="assignment_strategy" class="input">
                    <option value="round_robin">Round Robin (Availability Tiered)</option>
                    <option value="least_loaded">Least Loaded (Availability Tiered)</option>
                </select>
                <div>
                    <label class="mb-1 block text-xs text-muted uppercase">Team Members</label>
                    <div class="grid gap-1 sm:grid-cols-2 max-h-36 overflow-y-auto rounded border border-line p-2">
                        @foreach ($users as $user)
                            <label class="flex items-center gap-2 text-xs text-body">
                                <input type="checkbox" name="member_ids[]" value="{{ $user->id }}"> {{ $user->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="btn">Create Team<span class="btn__strip"></span></button>
            </form>

            <div class="space-y-4">
                @foreach ($teams as $team)
                    <form method="POST" action="{{ route('admin.helpdesk.teams.members', $team) }}" class="admin-card space-y-3">
                        @csrf
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-white">{{ $team->name }}</h3>
                                <p class="text-xs text-muted">{{ $team->tickets_count }} ticket(s) · {{ str_replace('_', ' ', $team->assignment_strategy) }}</p>
                            </div>
                        </div>
                        <div class="grid gap-1 sm:grid-cols-2">
                            @php $memberIds = $team->members->pluck('id')->all(); @endphp
                            @foreach ($users as $user)
                                <label class="flex items-center gap-2 text-xs text-body">
                                    <input type="checkbox" name="member_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, $memberIds, true))> {{ $user->name }}
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="tag border-accent text-accent">Update Team Members</button>
                    </form>
                @endforeach
            </div>
        </section>
    </div>
@endsection
