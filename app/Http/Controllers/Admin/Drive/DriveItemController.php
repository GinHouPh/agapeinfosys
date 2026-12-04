<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Http\Controllers\Controller;
use App\Models\Drive\DriveFavourite;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveTeam;
use App\Models\User;
use App\Services\Drive\DrivePermissionService;
use App\Services\Drive\DriveStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriveItemController extends Controller
{
    public function __construct(
        private readonly DriveStorageService $storage,
        private readonly DrivePermissionService $permissions,
    ) {}

    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'team_id' => ['required', 'exists:drive_teams,id'],
            'parent_id' => ['nullable', 'exists:drive_items,id'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'max:51200'],
            'relative_paths' => ['nullable', 'array'],
            'relative_paths.*' => ['nullable', 'string', 'max:500'],
        ]);

        $team = DriveTeam::query()->findOrFail($validated['team_id']);
        $parent = isset($validated['parent_id']) ? DriveItem::query()->findOrFail($validated['parent_id']) : null;

        if ($parent !== null) {
            abort_unless($this->permissions->canUpload($user, $parent), 403);
        } else {
            abort_unless($this->permissions->canWriteInTeam($user, $team), 403);
        }

        $uploaded = [];
        $files = $request->file('files', []);
        $relativePaths = $validated['relative_paths'] ?? [];

        try {
            foreach ($files as $index => $file) {
                $targetParent = $parent;
                $relPath = trim((string) ($relativePaths[$index] ?? ''));
                if ($relPath !== '' && str_contains($relPath, '/')) {
                    $dirPath = dirname($relPath);
                    if ($dirPath !== '.' && $dirPath !== '') {
                        $targetParent = $this->storage->ensurePath($team, $user, $dirPath, $parent);
                    }
                }

                $uploaded[] = $this->storage->uploadFile($team, $user, $file, $targetParent);
            }
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['uploaded' => count($uploaded)]);
        }

        return back()->with('status', count($uploaded).' file(s) uploaded.');
    }

    public function createFolder(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'team_id' => ['required', 'exists:drive_teams,id'],
            'parent_id' => ['nullable', 'exists:drive_items,id'],
            'name' => ['required', 'string', 'max:180'],
        ]);

        $team = DriveTeam::query()->findOrFail($validated['team_id']);
        $parent = isset($validated['parent_id']) ? DriveItem::query()->findOrFail($validated['parent_id']) : null;

        if ($parent !== null) {
            abort_unless($this->permissions->canWrite($user, $parent), 403);
        } else {
            abort_unless($this->permissions->canWriteInTeam($user, $team), 403);
        }

        $this->storage->createFolder($team, $user, $validated['name'], $parent);

        return back()->with('status', 'Folder created.');
    }

    public function createLink(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'team_id' => ['required', 'exists:drive_teams,id'],
            'parent_id' => ['nullable', 'exists:drive_items,id'],
            'name' => ['required', 'string', 'max:180'],
            'external_url' => ['required', 'url', 'max:2048'],
        ]);

        $team = DriveTeam::query()->findOrFail($validated['team_id']);
        $parent = isset($validated['parent_id']) ? DriveItem::query()->findOrFail($validated['parent_id']) : null;

        if ($parent !== null) {
            abort_unless($this->permissions->canWrite($user, $parent), 403);
        } else {
            abort_unless($this->permissions->canWriteInTeam($user, $team), 403);
        }

        $this->storage->createLink($team, $user, $validated['name'], $validated['external_url'], $parent);

        return back()->with('status', 'Link added.');
    }

    public function rename(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
        ]);

        $this->storage->rename($item, $user, $validated['name']);

        return back()->with('status', 'Item renamed.');
    }

    public function move(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:drive_items,id'],
        ]);

        $newParent = isset($validated['parent_id']) ? DriveItem::query()->findOrFail($validated['parent_id']) : null;
        if ($newParent !== null) {
            abort_unless($this->permissions->canWrite($user, $newParent), 403);
        }

        try {
            $this->storage->move($item, $user, $newParent);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Item moved.');
    }

    public function toggleFavourite(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canRead($user, $item), 403);

        $existing = DriveFavourite::query()
            ->where('user_id', $user->id)
            ->where('drive_item_id', $item->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $message = 'Removed from favourites.';
        } else {
            DriveFavourite::query()->create([
                'user_id' => $user->id,
                'drive_item_id' => $item->id,
                'created_at' => now(),
            ]);
            $message = 'Added to favourites.';
        }

        return back()->with('status', $message);
    }

    public function trash(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $this->storage->trash($item, $user);

        return back()->with('status', 'Moved to trash.');
    }

    public function restore(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $this->storage->restore($item, $user);

        return back()->with('status', 'Item restored.');
    }

    public function destroy(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $this->storage->permanentDelete($item);

        return back()->with('status', 'Item permanently deleted.');
    }

    public function download(Request $request, DriveItem $item): StreamedResponse|BinaryFileResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canRead($user, $item), 403);

        $this->storage->recordVisit($item, $user);

        if ($item->isFolder()) {
            $zipPath = $this->storage->buildZipArchive([$item]);

            return response()->download($zipPath, $item->name.'.zip')->deleteFileAfterSend(true);
        }

        if ($item->isDocument() && $item->document !== null) {
            $ext = $item->document->format === 'markdown' ? 'md' : 'html';

            return response((string) $item->document->content, 200, [
                'Content-Type' => $item->document->format === 'markdown' ? 'text/markdown' : 'text/html',
                'Content-Disposition' => 'attachment; filename="'.$item->name.'.'.$ext.'"',
            ]);
        }

        abort_if($item->storage_path === null || ! Storage::disk($item->storage_disk)->exists($item->storage_path), 404);

        return Storage::disk($item->storage_disk)->download($item->storage_path, $item->name);
    }

    public function preview(Request $request, DriveItem $item): BinaryFileResponse|StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canRead($user, $item), 403);

        $this->storage->recordVisit($item, $user);

        abort_if($item->storage_path === null || ! Storage::disk($item->storage_disk)->exists($item->storage_path), 404);

        $path = Storage::disk($item->storage_disk)->path($item->storage_path);

        return response()->file($path, [
            'Content-Type' => $item->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function bulkDownload(Request $request): BinaryFileResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:drive_items,id'],
        ]);

        $items = DriveItem::query()
            ->whereIn('id', $validated['item_ids'])
            ->get()
            ->filter(fn (DriveItem $item): bool => $this->permissions->canRead($user, $item));

        if ($items->isEmpty()) {
            return back()->with('error', 'No accessible items selected.');
        }

        $zipPath = $this->storage->buildZipArchive($items);

        return response()->download($zipPath, 'drive-export-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend(true);
    }

    public function bulkTrash(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:drive_items,id'],
        ]);

        $items = DriveItem::query()->whereIn('id', $validated['item_ids'])->get();
        $count = 0;

        foreach ($items as $item) {
            if ($this->permissions->canWrite($user, $item)) {
                $this->storage->trash($item, $user);
                $count++;
            }
        }

        return back()->with('status', $count.' item(s) moved to trash.');
    }
}
