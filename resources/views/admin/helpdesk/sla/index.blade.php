@extends('layouts.admin')

@section('title', 'SLA & Holidays')
@section('heading', 'Service Level Agreements & Business Holidays')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-6">
            <form method="POST" action="{{ route('admin.helpdesk.sla.policies.store') }}" class="admin-card space-y-3">
                @csrf
                <h2 class="text-base text-white">New SLA Policy</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="text" name="name" required placeholder="Policy name *" class="input">
                    <select name="holiday_list_id" class="input">
                        <option value="">No Holiday List</option>
                        @foreach ($holidayLists as $hl)
                            <option value="{{ $hl->id }}">{{ $hl->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-[11px] text-muted uppercase">Workday Start</label>
                        <input type="time" name="workday_start" value="09:00" required class="input">
                    </div>
                    <div>
                        <label class="block text-[11px] text-muted uppercase">Workday End</label>
                        <input type="time" name="workday_end" value="18:00" required class="input">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="is_default" value="1"> Default SLA
                        </label>
                    </div>
                </div>
                <div class="grid gap-2 sm:grid-cols-2 text-xs">
                    <input type="number" name="urgent_response" value="30" required placeholder="Urgent Resp (min)" class="input">
                    <input type="number" name="urgent_resolution" value="240" required placeholder="Urgent Res (min)" class="input">
                    <input type="number" name="high_response" value="120" required placeholder="High Resp (min)" class="input">
                    <input type="number" name="high_resolution" value="480" required placeholder="High Res (min)" class="input">
                    <input type="number" name="medium_response" value="240" required placeholder="Medium Resp (min)" class="input">
                    <input type="number" name="medium_resolution" value="1440" required placeholder="Medium Res (min)" class="input">
                    <input type="number" name="low_response" value="480" required placeholder="Low Resp (min)" class="input">
                    <input type="number" name="low_resolution" value="2880" required placeholder="Low Res (min)" class="input">
                </div>
                <button type="submit" class="btn">Create SLA Policy<span class="btn__strip"></span></button>
            </form>

            @foreach ($policies as $policy)
                <div class="admin-card space-y-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-white">{{ $policy->name }} @if($policy->is_default)<span class="badge badge--on ml-1">Default</span>@endif</h3>
                            <p class="text-xs text-muted">Holiday list: {{ $policy->holidayList?->name ?? 'None' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.helpdesk.sla.policies.toggle', $policy) }}">
                            @csrf
                            <button type="submit" class="tag">{{ $policy->is_active ? 'Disable' : 'Enable' }}</button>
                        </form>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-4 text-xs pt-2 border-t border-line">
                        @foreach ($policy->priorities as $row)
                            <div>
                                <span class="text-muted uppercase">{{ $row->priority }}</span>
                                <span class="block font-mono text-body">{{ $row->first_response_minutes }}m / {{ $row->resolution_minutes }}m</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <section class="space-y-6">
            <form method="POST" action="{{ route('admin.helpdesk.sla.holiday-lists.store') }}" class="admin-card space-y-3">
                @csrf
                <h2 class="text-base text-white">New Holiday List</h2>
                <input type="text" name="name" required placeholder="Holiday list name *" class="input">
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="date" name="from_date" required value="{{ now()->startOfYear()->toDateString() }}" class="input">
                    <input type="date" name="to_date" required value="{{ now()->endOfYear()->toDateString() }}" class="input">
                </div>
                <button type="submit" class="tag border-accent text-accent">Create Holiday List</button>
            </form>

            @foreach ($holidayLists as $hl)
                <div class="admin-card space-y-3">
                    <h3 class="text-white">{{ $hl->name }}</h3>
                    <p class="text-xs text-muted">{{ $hl->from_date->format('d M Y') }} – {{ $hl->to_date->format('d M Y') }}</p>
                    <form method="POST" action="{{ route('admin.helpdesk.sla.holidays.store', $hl) }}" class="flex gap-2">
                        @csrf
                        <input type="date" name="holiday_date" required class="input !w-auto">
                        <input type="text" name="description" required placeholder="Holiday name *" class="input">
                        <button type="submit" class="tag border-accent text-accent">Add</button>
                    </form>
                    <div class="space-y-1">
                        @foreach ($hl->holidays as $holiday)
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-body"><span class="font-mono text-white">{{ $holiday->holiday_date->format('d M Y') }}</span> — {{ $holiday->description }}</span>
                                <form method="POST" action="{{ route('admin.helpdesk.sla.holidays.destroy', $holiday) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-muted hover:text-accent">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    </div>
@endsection
