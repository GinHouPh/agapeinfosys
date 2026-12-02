@extends('layouts.admin')

@section('title', 'Workflow Automation')
@section('heading', 'CRM Workflow Automation')

@section('content')
    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Rule</th>
                        <th>Trigger Event</th>
                        <th>Last Triggered</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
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
                        <tr><td colspan="5" class="py-10 text-center text-muted">No automation rules configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
