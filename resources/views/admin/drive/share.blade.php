@extends('layouts.admin')

@section('title', 'Share: '.$item->name)
@section('heading', 'Share & Activity — '.$item->name)

@section('content')
    <div class="mb-4">
        <a href="{{ $item->parent ? route('admin.drive.folder', $item->parent) : route('admin.drive.index', ['team' => $item->drive_team_id]) }}" class="tag">
            ← Back to Drive
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- User & Team Permissions --}}
        <div class="admin-card space-y-5">
            <h2 class="text-lg text-white">People & Teams with Access</h2>

            <form method="POST" action="{{ route('admin.drive.share.permissions.store', $item) }}" class="space-y-3 border-b border-white/10 pb-5">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <select name="target_type" class="input">
                        <option value="user">Share with User</option>
                        <option value="team">Share with Team</option>
                    </select>
                    <select name="user_id" class="input">
                        <option value="">Select user...</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>

                <select name="drive_team_id" class="input w-full">
                    <option value="">Select team (if sharing with Team)...</option>
                    @foreach ($teams as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>

                <div class="flex flex-wrap gap-4 text-sm text-muted">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="can_read" value="1" checked> Read</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="can_comment" value="1"> Comment</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="can_write" value="1"> Write</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="can_upload" value="1"> Upload</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="can_share" value="1"> Share</label>
                </div>

                <button type="submit" class="tag border-accent text-accent">+ Grant Access</button>
            </form>

            <div class="space-y-2">
                @forelse ($item->permissions as $perm)
                    <div class="flex items-center justify-between gap-3 rounded border border-white/10 px-3 py-2 text-sm">
                        <div>
                            <span class="text-white font-medium">
                                {{ $perm->user?->name ?? ('Team: '.$perm->team?->name) }}
                            </span>
                            <div class="text-xs text-muted">
                                @if ($perm->can_read) Read @endif
                                @if ($perm->can_comment) · Comment @endif
                                @if ($perm->can_write) · Write @endif
                                @if ($perm->can_upload) · Upload @endif
                                @if ($perm->can_share) · Share @endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.drive.share.permissions.destroy', [$item, $perm]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-400 uppercase">Revoke</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-muted">Only the workspace owner and team members have access.</p>
                @endforelse
            </div>
        </div>

        {{-- Public Share Links --}}
        <div class="admin-card space-y-5">
            <h2 class="text-lg text-white">Public Share Links</h2>

            <form method="POST" action="{{ route('admin.drive.share.links.store', $item) }}" class="space-y-3 border-b border-white/10 pb-5">
                @csrf
                <div class="grid gap-3 sm:grid-cols-3">
                    <select name="access_level" class="input">
                        <option value="download">View & Download</option>
                        <option value="view">View Only</option>
                        <option value="comment">Comment</option>
                        <option value="edit">Edit</option>
                    </select>
                    <input type="password" name="password" placeholder="Password (optional)" class="input">
                    <input type="datetime-local" name="expires_at" class="input">
                </div>
                <button type="submit" class="tag border-accent text-accent">+ Create Public Link</button>
            </form>

            <div class="space-y-2.5">
                @forelse ($item->shareLinks as $link)
                    <div class="rounded border border-white/10 p-3 text-sm space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="tag text-[10px] uppercase {{ $link->isAccessible() ? 'border-accent text-accent' : '' }}">
                                {{ $link->isAccessible() ? 'Active' : 'Inactive / Expired' }} · {{ $link->access_level->label() }}
                            </span>
                            @if ($link->is_active)
                                <form method="POST" action="{{ route('admin.drive.share.links.destroy', [$item, $link]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-400 uppercase">Revoke</button>
                                </form>
                            @endif
                        </div>
                        <input type="text" readonly value="{{ route('drive.public.show', $link->token) }}" onclick="this.select()" class="input w-full text-xs">
                        <p class="text-xs text-muted">
                            Views: {{ $link->view_count }} · Downloads: {{ $link->download_count }}
                            @if ($link->requiresPassword()) · Password protected @endif
                            @if ($link->expires_at) · Expires {{ $link->expires_at->diffForHumans() }} @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-muted">No public share links created yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- CRM Record Links --}}
    <div class="admin-card mt-6 space-y-4">
        <h2 class="text-lg text-white">Linked CRM Records</h2>
        <form method="POST" action="{{ route('admin.drive.crm.store', $item) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <select name="entity_type" id="drive-crm-type" class="input !w-auto">
                <option value="company">Company</option>
                <option value="project">Project</option>
                <option value="deal">Deal</option>
                <option value="contract">Contract</option>
            </select>
            <select name="entity_id" required class="input !w-auto min-w-[220px]">
                <optgroup label="Companies">
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="Projects">
                    @foreach ($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="Deals">
                    @foreach ($deals as $d)
                        <option value="{{ $d->id }}">{{ $d->title }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="Contracts">
                    @foreach ($contracts as $ct)
                        <option value="{{ $ct->id }}">{{ $ct->title }}</option>
                    @endforeach
                </optgroup>
            </select>
            <button type="submit" class="tag border-accent text-accent">+ Link CRM Record</button>
        </form>

        <div class="flex flex-wrap gap-2">
            @forelse ($item->crmLinks as $crmLink)
                <div class="tag flex items-center gap-2">
                    <span>{{ class_basename($crmLink->linkable_type) }} #{{ $crmLink->linkable_id }}</span>
                    <form method="POST" action="{{ route('admin.drive.crm.destroy', [$item, $crmLink]) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-400">×</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-muted">Not linked to any CRM record yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Activity Log --}}
    <div class="admin-card mt-6 space-y-3">
        <h2 class="text-lg text-white">Activity Log</h2>
        <div class="space-y-2">
            @forelse ($item->activityLogs as $log)
                <div class="flex items-center justify-between text-sm border-b border-white/5 pb-2">
                    <span class="text-white">
                        {{ $log->user?->name ?? 'System' }}
                        <span class="text-muted">performed</span>
                        <span class="tag text-[10px] uppercase">{{ $log->action }}</span>
                        @if ($log->new_value)
                            <span class="text-muted">({{ $log->new_value }})</span>
                        @endif
                    </span>
                    <span class="text-xs text-muted">{{ $log->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-sm text-muted">No activity recorded yet.</p>
            @endforelse
        </div>
    </div>
@endsection
