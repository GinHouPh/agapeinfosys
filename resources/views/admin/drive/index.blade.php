@extends('layouts.admin')

@section('title', $heading.' — Drive')
@section('heading', $heading)

@section('content')
    <div id="drive-explorer" class="space-y-5" data-team-id="{{ $team->id }}" data-parent-id="{{ $folder?->id ?? '' }}" data-upload-url="{{ route('admin.drive.upload') }}" data-csrf="{{ csrf_token() }}">
        {{-- Top Workspace & Quota Bar --}}
        <div class="admin-card flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                @if ($mode === 'workspace')
                    <form method="GET" action="{{ route('admin.drive.index') }}" class="flex items-center gap-2">
                        <label for="drive-team-select" class="text-xs uppercase tracking-wider text-muted">Workspace</label>
                        <select id="drive-team-select" name="team" onchange="this.form.submit()" class="input !w-auto !py-1.5 text-sm">
                            @foreach ($teams as $t)
                                <option value="{{ $t->id }}" @selected($t->id === $team->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <nav class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
                    <a href="{{ route('admin.drive.index', ['team' => $team->id]) }}" class="hover:text-white">{{ $team->name }}</a>
                    @foreach ($breadcrumbs as $crumb)
                        <span>/</span>
                        <a href="{{ route('admin.drive.folder', $crumb) }}" class="hover:text-white {{ $loop->last ? 'text-white font-medium' : '' }}">
                            {{ $crumb->name }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-4 text-xs text-muted">
                <div class="w-44">
                    <div class="flex justify-between mb-1">
                        <span>Storage</span>
                        <span>{{ number_format($team->storage_used_bytes / 1048576, 1) }} / {{ number_format($team->quota_bytes / 1048576, 0) }} MB</span>
                    </div>
                    <div class="h-1.5 w-full rounded bg-white/10 overflow-hidden">
                        <div class="h-full bg-accent" style="width: {{ $team->usagePercent() }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Action & Filter Toolbar --}}
        <div class="admin-card flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @if ($canUpload && $mode === 'workspace')
                    <label class="tag border-accent text-accent cursor-pointer">
                        + Upload Files
                        <input type="file" id="drive-file-input" multiple class="hidden">
                    </label>
                    <label class="tag cursor-pointer">
                        + Upload Folder
                        <input type="file" id="drive-folder-input" webkitdirectory directory multiple class="hidden">
                    </label>
                @endif

                @if ($canWrite && $mode === 'workspace')
                    <button type="button" data-drive-modal-open="drive-folder-modal" class="tag">+ New Folder</button>
                    <button type="button" data-drive-modal-open="drive-doc-modal" class="tag">+ New Document</button>
                    <button type="button" data-drive-modal-open="drive-link-modal" class="tag">+ New Link</button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($mode === 'workspace')
                    <form method="GET" action="{{ $folder ? route('admin.drive.folder', $folder) : route('admin.drive.index') }}" class="flex items-center gap-2">
                        @if (! $folder)
                            <input type="hidden" name="team" value="{{ $team->id }}">
                        @endif
                        <input type="search" name="q" value="{{ $search }}" placeholder="Search in workspace..." class="input !w-48 !py-1.5 text-sm">
                        <select name="sort" onchange="this.form.submit()" class="input !w-auto !py-1.5 text-sm">
                            <option value="name" @selected($sort === 'name')>Name</option>
                            <option value="updated" @selected($sort === 'updated')>Modified</option>
                            <option value="size" @selected($sort === 'size')>Size</option>
                        </select>
                    </form>
                @endif

                <div class="flex items-center border border-white/10 rounded overflow-hidden">
                    <button type="button" data-drive-view="list" class="px-2.5 py-1 text-xs text-muted hover:text-white">List</button>
                    <button type="button" data-drive-view="grid" class="px-2.5 py-1 text-xs text-muted hover:text-white">Grid</button>
                </div>
            </div>
        </div>

        {{-- Upload Progress Bar --}}
        <div id="drive-upload-status" class="admin-card hidden text-sm text-white"></div>

        {{-- Bulk Selection Bar --}}
        <div id="drive-bulk-bar" class="admin-card hidden items-center justify-between gap-3 border-accent/40">
            <span class="text-sm text-white"><strong id="drive-bulk-count">0</strong> selected</span>
            <div class="flex items-center gap-2">
                <form id="drive-bulk-download-form" method="POST" action="{{ route('admin.drive.bulk.download') }}">
                    @csrf
                    <div class="drive-bulk-inputs"></div>
                    <button type="submit" class="tag border-accent text-accent">Download ZIP</button>
                </form>
                @if ($mode !== 'trash')
                    <form id="drive-bulk-trash-form" method="POST" action="{{ route('admin.drive.bulk.trash') }}">
                        @csrf
                        <div class="drive-bulk-inputs"></div>
                        <button type="submit" class="tag text-red-400 border-red-400/40">Move to Trash</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Dropzone & Items Container --}}
        <div id="drive-dropzone" class="relative rounded-xl transition">
            {{-- List View --}}
            <div id="drive-list-view" class="admin-card !p-0">
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="w-8"><input type="checkbox" id="drive-select-all"></th>
                                <th>Name</th>
                                <th>Owner</th>
                                <th>Size</th>
                                <th>Updated</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                @php $isFav = in_array($item->id, $favouriteIds, true); @endphp
                                <tr data-item-id="{{ $item->id }}">
                                    <td><input type="checkbox" class="drive-item-checkbox" value="{{ $item->id }}"></td>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <span class="tag text-[10px] uppercase">{{ $item->type->label() }}</span>
                                            @if ($item->isFolder())
                                                <a href="{{ route('admin.drive.folder', $item) }}" class="text-white font-medium hover:text-accent">{{ $item->name }}</a>
                                            @elseif ($item->isDocument())
                                                <a href="{{ route('admin.drive.documents.edit', $item) }}" class="text-white font-medium hover:text-accent">{{ $item->name }}</a>
                                            @elseif ($item->isLink())
                                                <a href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline">{{ $item->name }} ↗</a>
                                            @else
                                                <button type="button"
                                                    class="text-white font-medium hover:text-accent text-left"
                                                    data-drive-preview
                                                    data-preview-url="{{ route('admin.drive.items.preview', $item) }}"
                                                    data-download-url="{{ route('admin.drive.items.download', $item) }}"
                                                    data-name="{{ $item->name }}"
                                                    data-mime="{{ $item->mime_type ?? '' }}">
                                                    {{ $item->name }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-muted text-sm">{{ $item->owner?->name ?? '—' }}</td>
                                    <td class="text-muted text-sm">{{ $item->formattedSize() }}</td>
                                    <td class="text-muted text-xs">{{ $item->updated_at?->diffForHumans() }}</td>
                                    <td class="text-right">
                                        <div class="flex justify-end items-center gap-2.5 text-xs">
                                            @if ($mode === 'trash')
                                                <form method="POST" action="{{ route('admin.drive.items.restore', $item) }}">
                                                    @csrf
                                                    <button type="submit" class="text-accent uppercase">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.drive.items.destroy', $item) }}" onsubmit="return confirm('Permanently delete this item?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-400 uppercase">Delete</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.drive.items.favourite', $item) }}">
                                                    @csrf
                                                    <button type="submit" title="Toggle Favourite" class="{{ $isFav ? 'text-yellow-400' : 'text-muted hover:text-white' }}">★</button>
                                                </form>
                                                @if (! $item->isLink())
                                                    <a href="{{ route('admin.drive.items.download', $item) }}" class="text-accent uppercase">Download</a>
                                                @endif
                                                <a href="{{ route('admin.drive.share.show', $item) }}" class="text-muted hover:text-white uppercase">Share</a>
                                                <button type="button" class="text-muted hover:text-white uppercase"
                                                    data-drive-rename
                                                    data-action="{{ route('admin.drive.items.rename', $item) }}"
                                                    data-name="{{ $item->name }}">Rename</button>
                                                @if ($mode === 'workspace')
                                                    <button type="button" class="text-muted hover:text-white uppercase"
                                                        data-drive-move
                                                        data-action="{{ route('admin.drive.items.move', $item) }}"
                                                        data-name="{{ $item->name }}">Move</button>
                                                @endif
                                                <form method="POST" action="{{ route('admin.drive.items.trash', $item) }}">
                                                    @csrf
                                                    <button type="submit" class="text-red-400 uppercase">Trash</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-10">
                                        This view is empty. Upload files or create a folder to get started.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Grid View --}}
            <div id="drive-grid-view" class="hidden grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                @forelse ($items as $item)
                    <div class="admin-card flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="tag text-[10px] uppercase">{{ $item->type->label() }}</span>
                            <input type="checkbox" class="drive-item-checkbox" value="{{ $item->id }}">
                        </div>
                        <div>
                            @if ($item->isFolder())
                                <a href="{{ route('admin.drive.folder', $item) }}" class="text-white font-medium hover:text-accent break-words">{{ $item->name }}</a>
                            @elseif ($item->isLink())
                                <a href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline break-words">{{ $item->name }} ↗</a>
                            @else
                                <button type="button"
                                    class="text-white font-medium hover:text-accent text-left break-words"
                                    data-drive-preview
                                    data-preview-url="{{ route('admin.drive.items.preview', $item) }}"
                                    data-download-url="{{ route('admin.drive.items.download', $item) }}"
                                    data-name="{{ $item->name }}"
                                    data-mime="{{ $item->mime_type ?? '' }}">
                                    {{ $item->name }}
                                </button>
                            @endif
                            <p class="text-xs text-muted mt-1">{{ $item->formattedSize() }} · {{ $item->updated_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-white/10 text-xs">
                            @if (! $item->isLink() && $mode !== 'trash')
                                <a href="{{ route('admin.drive.items.download', $item) }}" class="text-accent uppercase">Download</a>
                            @else
                                <span></span>
                            @endif
                            @if ($mode === 'trash')
                                <form method="POST" action="{{ route('admin.drive.items.restore', $item) }}">
                                    @csrf
                                    <button type="submit" class="text-accent uppercase">Restore</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.drive.items.trash', $item) }}">
                                    @csrf
                                    <button type="submit" class="text-red-400 uppercase">Trash</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="admin-card col-span-full text-center text-muted py-10">
                        This view is empty.
                    </div>
                @endforelse
            </div>
        </div>

        <div>{{ $items->links() }}</div>
    </div>

    {{-- New Folder Modal --}}
    <div id="drive-folder-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('admin.drive.folders.store') }}" class="admin-card w-full max-w-md space-y-4">
            @csrf
            <input type="hidden" name="team_id" value="{{ $team->id }}">
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <h3 class="text-lg text-white">Create Folder</h3>
            <input type="text" name="name" required placeholder="Folder name" class="input w-full">
            <div class="flex justify-end gap-2">
                <button type="button" data-drive-modal-close="drive-folder-modal" class="tag">Cancel</button>
                <button type="submit" class="tag border-accent text-accent">Create</button>
            </div>
        </form>
    </div>

    {{-- New Document Modal --}}
    <div id="drive-doc-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('admin.drive.documents.store') }}" class="admin-card w-full max-w-md space-y-4">
            @csrf
            <input type="hidden" name="team_id" value="{{ $team->id }}">
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <h3 class="text-lg text-white">Create Document</h3>
            <input type="text" name="title" required placeholder="Document title" class="input w-full">
            <select name="format" class="input w-full">
                <option value="html">Rich Text Document</option>
                <option value="markdown">Markdown Document</option>
            </select>
            <div class="flex justify-end gap-2">
                <button type="button" data-drive-modal-close="drive-doc-modal" class="tag">Cancel</button>
                <button type="submit" class="tag border-accent text-accent">Create & Open</button>
            </div>
        </form>
    </div>

    {{-- New Link Modal --}}
    <div id="drive-link-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('admin.drive.links.store') }}" class="admin-card w-full max-w-md space-y-4">
            @csrf
            <input type="hidden" name="team_id" value="{{ $team->id }}">
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <h3 class="text-lg text-white">Add External Link</h3>
            <input type="text" name="name" required placeholder="Bookmark name" class="input w-full">
            <input type="url" name="external_url" required placeholder="https://example.com" class="input w-full">
            <div class="flex justify-end gap-2">
                <button type="button" data-drive-modal-close="drive-link-modal" class="tag">Cancel</button>
                <button type="submit" class="tag border-accent text-accent">Save Link</button>
            </div>
        </form>
    </div>

    {{-- Rename Modal --}}
    <div id="drive-rename-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <form id="drive-rename-form" method="POST" action="" class="admin-card w-full max-w-md space-y-4">
            @csrf @method('PATCH')
            <h3 class="text-lg text-white">Rename Item</h3>
            <input type="text" id="drive-rename-input" name="name" required class="input w-full">
            <div class="flex justify-end gap-2">
                <button type="button" data-drive-modal-close="drive-rename-modal" class="tag">Cancel</button>
                <button type="submit" class="tag border-accent text-accent">Save</button>
            </div>
        </form>
    </div>

    {{-- Move Modal --}}
    <div id="drive-move-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <form id="drive-move-form" method="POST" action="" class="admin-card w-full max-w-md space-y-4">
            @csrf @method('PATCH')
            <h3 class="text-lg text-white">Move <span id="drive-move-label"></span></h3>
            <select name="parent_id" class="input w-full">
                <option value="">Workspace Root ({{ $team->name }})</option>
                @foreach ($folders as $f)
                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                @endforeach
            </select>
            <div class="flex justify-end gap-2">
                <button type="button" data-drive-modal-close="drive-move-modal" class="tag">Cancel</button>
                <button type="submit" class="tag border-accent text-accent">Move Here</button>
            </div>
        </form>
    </div>

    {{-- File Preview Modal --}}
    <div id="drive-preview-modal" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
        <div class="admin-card w-full max-w-4xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 id="drive-preview-title" class="text-lg text-white truncate">Preview</h3>
                <div class="flex items-center gap-3">
                    <a id="drive-preview-download" href="#" class="tag border-accent text-accent">Download</a>
                    <button type="button" data-drive-modal-close="drive-preview-modal" class="tag">Close</button>
                </div>
            </div>
            <div id="drive-preview-body" class="max-h-[70vh] overflow-auto rounded bg-black/40 p-3 flex items-center justify-center"></div>
        </div>
    </div>
@endsection
