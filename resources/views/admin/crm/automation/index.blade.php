@extends('layouts.admin')

@section('title', 'Workflow Automation & SLAs')
@section('heading', 'CRM Automation, Assignment & SLAs')

@section('content')
    <div class="space-y-8">
        <section class="admin-card !p-0">
            <div class="px-6 pt-5"><h2 class="text-lg text-white">Event Automation Rules</h2></div>
            <div class="overflow-x-auto p-6">
                <table class="admin-table">
                    <thead>
                        <tr><th>Rule</th><th>Trigger Event</th><th>Last Triggered</th><th>Status</th><th class="text-right">Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($rules as $rule)
                            <tr>
                                <td class="text-white">{{ $rule->name }}</td>
                                <td class="font-mono text-xs text-muted">{{ $rule->trigger_event }}</td>
                                <td class="text-muted">{{ $rule->last_triggered_at?->format('d M Y, H:i') ?? 'Never' }}</td>
                                <td><span class="badge {{ $rule->is_active ? 'badge--on' : 'badge--off' }}">{{ $rule->is_active ? 'Active' : 'Paused' }}</span></td>
                                <td class="text-right">
                                    <form action="{{ route('admin.crm.automation.toggle', $rule) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="tag hover:border-accent hover:text-accent">{{ $rule->is_active ? 'Pause' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-muted">No automation rules configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-lg text-white">Auto-Assignment Rules (Round-Robin & Least-Loaded)</h2>
            <form action="{{ route('admin.crm.automation.assignment.store') }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                @csrf
                <input type="text" name="name" required placeholder="Rule Name (e.g. Sales Round-Robin)" class="input">
                <select name="target_type" class="input">
                    <option value="lead">Leads</option>
                    <option value="ticket">Support Tickets</option>
                </select>
                <select name="strategy" class="input">
                    <option value="round_robin">Round Robin</option>
                    <option value="least_loaded">Least Loaded</option>
                </select>
                <select name="user_ids[]" multiple required class="input">
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="tag border-accent text-accent sm:col-span-4 w-fit">+ Create Assignment Rule</button>
            </form>

            <div class="overflow-x-auto pt-2">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Target</th><th>Strategy</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                    <tbody>
                        @forelse ($assignmentRules as $ar)
                            <tr>
                                <td class="text-white">{{ $ar->name }}</td>
                                <td class="text-muted">{{ ucfirst($ar->target_type) }}</td>
                                <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $ar->strategy)) }}</td>
                                <td><span class="badge {{ $ar->is_active ? 'badge--on' : 'badge--off' }}">{{ $ar->is_active ? 'Active' : 'Paused' }}</span></td>
                                <td class="text-right">
                                    <form action="{{ route('admin.crm.automation.assignment.toggle', $ar) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="tag">{{ $ar->is_active ? 'Pause' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-muted">No assignment rules yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card space-y-4">
            <h2 class="text-lg text-white">SLA Policies</h2>
            <form action="{{ route('admin.crm.automation.sla.store') }}" method="POST" class="grid gap-3 sm:grid-cols-5">
                @csrf
                <input type="text" name="name" required placeholder="Policy Name" class="input">
                <select name="target_type" class="input">
                    <option value="lead">Lead</option>
                    <option value="deal">Deal</option>
                    <option value="ticket">Ticket</option>
                </select>
                <select name="priority" class="input">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
                <input type="number" name="first_response_minutes" value="240" required placeholder="Response (mins)" class="input">
                <input type="number" name="resolution_minutes" value="1440" required placeholder="Resolution (mins)" class="input">
                <button type="submit" class="tag border-accent text-accent sm:col-span-5 w-fit">+ Add SLA Policy</button>
            </form>

            <div class="overflow-x-auto pt-2">
                <table class="admin-table">
                    <thead><tr><th>Policy</th><th>Target</th><th>Priority</th><th>First Response</th><th>Resolution</th></tr></thead>
                    <tbody>
                        @foreach ($slaPolicies as $sla)
                            <tr>
                                <td class="text-white">{{ $sla->name }}</td>
                                <td class="text-muted">{{ ucfirst($sla->target_type) }}</td>
                                <td class="text-muted">{{ ucfirst($sla->priority) }}</td>
                                <td class="text-white">{{ $sla->first_response_minutes }}m</td>
                                <td class="text-white">{{ $sla->resolution_minutes }}m</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
