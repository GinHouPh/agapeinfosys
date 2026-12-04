<?php

namespace App\Services\Drive;

use App\Enums\Drive\DriveItemType;
use App\Enums\Drive\DriveTeamRole;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveRecent;
use App\Models\Drive\DriveTeam;
use App\Models\Drive\DriveTeamMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class DriveStorageService
{
    public function __construct(
        private readonly DriveActivityService $activity,
    ) {}

    /**
     * Return or provision the user's personal Drive workspace.
     */
    public function personalTeamFor(User $user): DriveTeam
    {
        $team = DriveTeam::query()
            ->where('owner_id', $user->id)
            ->where('is_personal', true)
            ->first();

        if ($team !== null) {
            return $team;
        }

        return DB::transaction(function () use ($user): DriveTeam {
            $team = DriveTeam::query()->create([
                'name' => 'My Drive',
                'slug' => 'personal-'.$user->id.'-'.Str::lower(Str::random(6)),
                'owner_id' => $user->id,
                'is_personal' => true,
                'is_public' => false,
                'storage_used_bytes' => 0,
                'quota_bytes' => 5368709120,
                'icon' => 'folder',
            ]);

            DriveTeamMember::query()->create([
                'drive_team_id' => $team->id,
                'user_id' => $user->id,
                'role' => DriveTeamRole::Owner,
            ]);

            return $team;
        });
    }

    /**
     * Create a folder inside a team, optionally nested under a parent folder.
     */
    public function createFolder(
        DriveTeam $team,
        User $user,
        string $name,
        ?DriveItem $parent = null,
    ): DriveItem {
        $uniqueName = $this->uniqueName($team, $parent?->id, $name);

        $folder = DriveItem::query()->create([
            'drive_team_id' => $team->id,
            'parent_id' => $parent?->id,
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => $uniqueName,
            'slug' => Str::slug($uniqueName),
        ]);

        $this->activity->log($folder, $user, 'create', null, $folder->name);

        return $folder;
    }

    /**
     * Ensure a nested folder path (e.g. "Design/2026/Assets") exists and return the leaf folder.
     */
    public function ensurePath(DriveTeam $team, User $user, string $relativePath, ?DriveItem $parent = null): ?DriveItem
    {
        $segments = array_values(array_filter(
            explode('/', str_replace('\\', '/', $relativePath)),
            fn (string $segment): bool => $segment !== '' && $segment !== '.' && $segment !== '..',
        ));

        $currentParent = $parent;
        foreach ($segments as $segment) {
            $existing = DriveItem::query()
                ->where('drive_team_id', $team->id)
                ->where('parent_id', $currentParent?->id)
                ->where('type', DriveItemType::Folder)
                ->where('is_trashed', false)
                ->where('name', $segment)
                ->first();

            $currentParent = $existing ?? $this->createFolder($team, $user, $segment, $currentParent);
        }

        return $currentParent;
    }

    /**
     * Upload a file to private storage and record its metadata + team quota usage.
     */
    public function uploadFile(
        DriveTeam $team,
        User $user,
        UploadedFile $file,
        ?DriveItem $parent = null,
    ): DriveItem {
        $size = (int) ($file->getSize() ?? 0);

        if (! $team->hasQuotaFor($size)) {
            throw new RuntimeException('Storage quota exceeded for this Drive workspace.');
        }

        $originalName = $file->getClientOriginalName() ?: 'untitled';
        $uniqueName = $this->uniqueName($team, $parent?->id, $originalName);
        $disk = 'local';
        $storedPath = $file->store('drive/teams/'.$team->id, $disk);

        if ($storedPath === false) {
            throw new RuntimeException('Failed to store uploaded file.');
        }

        return DB::transaction(function () use ($team, $user, $parent, $file, $size, $uniqueName, $disk, $storedPath): DriveItem {
            $item = DriveItem::query()->create([
                'drive_team_id' => $team->id,
                'parent_id' => $parent?->id,
                'owner_id' => $user->id,
                'type' => DriveItemType::File,
                'name' => $uniqueName,
                'slug' => Str::slug(pathinfo($uniqueName, PATHINFO_FILENAME)),
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'extension' => strtolower((string) $file->getClientOriginalExtension()),
                'size_bytes' => $size,
                'storage_disk' => $disk,
                'storage_path' => $storedPath,
            ]);

            $team->increment('storage_used_bytes', $size);
            $this->activity->log($item, $user, 'upload', null, $item->name, ['size_bytes' => $size]);

            return $item;
        });
    }

    /**
     * Create an external bookmark link item.
     */
    public function createLink(
        DriveTeam $team,
        User $user,
        string $name,
        string $url,
        ?DriveItem $parent = null,
    ): DriveItem {
        $uniqueName = $this->uniqueName($team, $parent?->id, $name);

        $item = DriveItem::query()->create([
            'drive_team_id' => $team->id,
            'parent_id' => $parent?->id,
            'owner_id' => $user->id,
            'type' => DriveItemType::Link,
            'name' => $uniqueName,
            'slug' => Str::slug($uniqueName),
            'external_url' => $url,
        ]);

        $this->activity->log($item, $user, 'create', null, $url);

        return $item;
    }

    public function rename(DriveItem $item, User $user, string $newName): DriveItem
    {
        $oldName = $item->name;
        $uniqueName = $this->uniqueName($item->team, $item->parent_id, $newName, $item->id);

        $item->update([
            'name' => $uniqueName,
            'slug' => Str::slug(pathinfo($uniqueName, PATHINFO_FILENAME)),
        ]);

        $this->activity->log($item, $user, 'rename', $oldName, $uniqueName);

        return $item;
    }

    public function move(DriveItem $item, User $user, ?DriveItem $newParent = null): DriveItem
    {
        if ($newParent !== null) {
            if (! $newParent->isFolder()) {
                throw new RuntimeException('Target destination must be a folder.');
            }

            if ($newParent->id === $item->id || $this->isDescendant($newParent, $item)) {
                throw new RuntimeException('Cannot move a folder into itself or one of its subfolders.');
            }

            if ($newParent->drive_team_id !== $item->drive_team_id) {
                throw new RuntimeException('Cross-workspace moves are not permitted.');
            }
        }

        $oldParentId = $item->parent_id;
        $uniqueName = $this->uniqueName($item->team, $newParent?->id, $item->name, $item->id);

        $item->update([
            'parent_id' => $newParent?->id,
            'name' => $uniqueName,
        ]);

        $this->activity->log($item, $user, 'move', (string) ($oldParentId ?? 'root'), (string) ($newParent?->id ?? 'root'));

        return $item;
    }

    public function trash(DriveItem $item, User $user): void
    {
        $this->setTrashedRecursive($item, true, $user);
        $this->activity->log($item, $user, 'trash', null, $item->name);
    }

    public function restore(DriveItem $item, User $user): void
    {
        // If parent folder is trashed, restore to workspace root so item is reachable.
        if ($item->parent !== null && $item->parent->is_trashed) {
            $item->update(['parent_id' => null]);
        }

        $this->setTrashedRecursive($item, false, $user);
        $this->activity->log($item, $user, 'restore', null, $item->name);
    }

    /**
     * Permanently delete an item (and its subtree), freeing stored files and team quota.
     */
    public function permanentDelete(DriveItem $item): void
    {
        DB::transaction(function () use ($item): void {
            $freedBytes = $this->deleteSubtreeFiles($item);
            $team = $item->team;

            $item->forceDelete();

            if ($team !== null && $freedBytes > 0) {
                $newUsed = max(0, $team->storage_used_bytes - $freedBytes);
                $team->update(['storage_used_bytes' => $newUsed]);
            }
        });
    }

    public function recordVisit(DriveItem $item, User $user): void
    {
        $item->update(['last_accessed_at' => now()]);

        DriveRecent::query()->updateOrCreate(
            ['user_id' => $user->id, 'drive_item_id' => $item->id],
            ['opened_at' => now()],
        );
    }

    /**
     * Build a temporary ZIP archive containing the selected items and return its path.
     *
     * @param  iterable<DriveItem>  $items
     */
    public function buildZipArchive(iterable $items): string
    {
        $zipPath = storage_path('app/private/drive/tmp/'.Str::uuid().'.zip');
        $dir = dirname($zipPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create ZIP archive.');
        }

        foreach ($items as $item) {
            $this->addItemToZip($zip, $item, '');
        }

        $zip->close();

        return $zipPath;
    }

    private function addItemToZip(ZipArchive $zip, DriveItem $item, string $prefix): void
    {
        if ($item->is_trashed) {
            return;
        }

        $entryName = $prefix !== '' ? $prefix.'/'.$item->name : $item->name;

        if ($item->isFolder()) {
            $zip->addEmptyDir($entryName);
            foreach ($item->children()->where('is_trashed', false)->get() as $child) {
                $this->addItemToZip($zip, $child, $entryName);
            }

            return;
        }

        if ($item->isDocument() && $item->document !== null) {
            $ext = $item->document->format === 'markdown' ? '.md' : '.html';
            $zip->addFromString($entryName.$ext, (string) $item->document->content);

            return;
        }

        if ($item->storage_path !== null && Storage::disk($item->storage_disk)->exists($item->storage_path)) {
            $fullPath = Storage::disk($item->storage_disk)->path($item->storage_path);
            $zip->addFile($fullPath, $entryName);
        }
    }

    private function setTrashedRecursive(DriveItem $item, bool $trashed, User $user): void
    {
        $item->update([
            'is_trashed' => $trashed,
            'trashed_at' => $trashed ? now() : null,
            'trashed_by' => $trashed ? $user->id : null,
        ]);

        if ($item->isFolder()) {
            foreach ($item->children as $child) {
                $this->setTrashedRecursive($child, $trashed, $user);
            }
        }
    }

    private function deleteSubtreeFiles(DriveItem $item): int
    {
        $freed = 0;

        if ($item->isFolder()) {
            foreach ($item->children()->withTrashed()->get() as $child) {
                $freed += $this->deleteSubtreeFiles($child);
            }
        }

        if ($item->storage_path !== null) {
            Storage::disk($item->storage_disk)->delete($item->storage_path);
            $freed += $item->size_bytes;
        }

        if ($item->thumbnail_path !== null) {
            Storage::disk($item->storage_disk)->delete($item->thumbnail_path);
        }

        return $freed;
    }

    private function isDescendant(DriveItem $candidate, DriveItem $ancestor): bool
    {
        $current = $candidate->parent;
        $guard = 0;

        while ($current !== null && $guard < 30) {
            if ($current->id === $ancestor->id) {
                return true;
            }
            $current = $current->parent;
            $guard++;
        }

        return false;
    }

    private function uniqueName(DriveTeam $team, ?int $parentId, string $desiredName, ?int $ignoreId = null): string
    {
        $desiredName = trim($desiredName) !== '' ? trim($desiredName) : 'Untitled';
        $base = pathinfo($desiredName, PATHINFO_FILENAME);
        $ext = pathinfo($desiredName, PATHINFO_EXTENSION);

        $candidate = $desiredName;
        $counter = 1;

        while (
            DriveItem::query()
                ->where('drive_team_id', $team->id)
                ->where('parent_id', $parentId)
                ->where('is_trashed', false)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('name', $candidate)
                ->exists()
        ) {
            $suffix = ' ('.$counter.')';
            $candidate = $ext !== '' ? $base.$suffix.'.'.$ext : $desiredName.$suffix;
            $counter++;
        }

        return $candidate;
    }
}
