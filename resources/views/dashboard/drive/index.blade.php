@extends('layouts.app')

@section('title', 'Drive — Client Portal')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => $folder ? $folder->name : 'Shared Drive',
        'lead' => 'Files, folders, and project deliverables shared with your account.',
    ])

    @if ($folder)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ $folder->parent ? route('dashboard.drive.folder', $folder->parent) : route('dashboard.drive.index') }}" class="tag">
                ← Back
            </a>

            @if ($canUpload)
                <form method="POST" action="{{ route('dashboard.drive.upload', $folder) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                    @csrf
                    <input type="file" name="file" required class="input !w-auto text-sm">
                    <button type="submit" class="tag border-accent text-accent">Upload File</button>
                </form>
            @endif
        </div>
    @endif

    <div class="rounded-xl border border-line bg-white/5 overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase text-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Size</th>
                    <th class="px-4 py-3">Updated</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr class="border-b border-line/50">
                        <td class="px-4 py-3">
                            @if ($item->isFolder())
                                <a href="{{ route('dashboard.drive.folder', $item) }}" class="text-white font-medium hover:text-accent">
                                    {{ $item->name }}
                                </a>
                            @elseif ($item->isLink())
                                <a href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline">
                                    {{ $item->name }} ↗
                                </a>
                            @else
                                <span class="text-white font-medium">{{ $item->name }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $item->type->label() }}</td>
                        <td class="px-4 py-3 text-muted">{{ $item->formattedSize() }}</td>
                        <td class="px-4 py-3 text-muted text-xs">{{ $item->updated_at?->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-right">
                            @if (! $item->isLink())
                                <a href="{{ route('dashboard.drive.download', $item) }}" class="text-xs text-accent uppercase">
                                    Download{{ $item->isFolder() ? ' ZIP' : '' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-muted">
                            No files or folders have been shared with you yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $items->links() }}</div>

    @include('dashboard.partials.end')
@endsection
