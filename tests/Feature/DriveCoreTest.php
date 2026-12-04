<?php

namespace Tests\Feature;

use App\Enums\Drive\DriveTeamRole;
use App\Models\Drive\DrivePermission;
use App\Models\Drive\DriveTeam;
use App\Models\Drive\DriveTeamMember;
use App\Models\User;
use App\Services\Drive\DriveDocumentService;
use App\Services\Drive\DrivePermissionService;
use App\Services\Drive\DriveStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DriveCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_team_and_folder_hierarchy_and_quota(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $storage = app(DriveStorageService::class);

        $team = $storage->personalTeamFor($user);
        $this->assertTrue($team->is_personal);
        $this->assertSame($team->id, $storage->personalTeamFor($user)->id);

        $leaf = $storage->ensurePath($team, $user, 'Projects/2026/Design');
        $this->assertNotNull($leaf);
        $this->assertSame('Design', $leaf->name);
        $this->assertCount(3, $leaf->breadcrumbs());

        $file = UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf');
        $item = $storage->uploadFile($team, $user, $file, $leaf);

        $team->refresh();
        $this->assertSame($item->size_bytes, $team->storage_used_bytes);
        Storage::disk('local')->assertExists($item->storage_path);

        // Enforce quota
        $team->update(['quota_bytes' => $team->storage_used_bytes + 10]);
        $this->expectException(RuntimeException::class);
        $storage->uploadFile($team, $user, UploadedFile::fake()->create('too-big.pdf', 50));
    }

    public function test_trash_restore_and_permanent_delete_frees_quota(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($user);

        $folder = $storage->createFolder($team, $user, 'Archive');
        $item = $storage->uploadFile($team, $user, UploadedFile::fake()->create('notes.txt', 20), $folder);
        $path = $item->storage_path;

        $storage->trash($folder, $user);
        $this->assertTrue($folder->fresh()->is_trashed);
        $this->assertTrue($item->fresh()->is_trashed);

        $storage->restore($folder->fresh(), $user);
        $this->assertFalse($folder->fresh()->is_trashed);
        $this->assertFalse($item->fresh()->is_trashed);

        $storage->permanentDelete($folder->fresh());
        $this->assertDatabaseMissing('drive_items', ['id' => $item->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertSame(0, $team->fresh()->storage_used_bytes);
    }

    public function test_circular_move_is_blocked(): void
    {
        $user = User::factory()->create();
        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($user);

        $parent = $storage->createFolder($team, $user, 'Parent');
        $child = $storage->createFolder($team, $user, 'Child', $parent);

        $this->expectException(RuntimeException::class);
        $storage->move($parent, $user, $child);
    }

    public function test_permission_inheritance_and_team_roles(): void
    {
        $owner = User::factory()->create(['is_admin' => false]);
        $guest = User::factory()->create(['is_admin' => false]);
        $viewer = User::factory()->create(['is_admin' => false]);

        $storage = app(DriveStorageService::class);
        $perms = app(DrivePermissionService::class);

        $team = DriveTeam::query()->create([
            'name' => 'Engineering',
            'slug' => 'engineering',
            'owner_id' => $owner->id,
            'is_personal' => false,
        ]);
        DriveTeamMember::query()->create([
            'drive_team_id' => $team->id,
            'user_id' => $viewer->id,
            'role' => DriveTeamRole::Viewer,
        ]);

        $folder = $storage->createFolder($team, $owner, 'Specs');
        $nested = $storage->createFolder($team, $owner, 'V1', $folder);

        $this->assertFalse($perms->canRead($guest, $nested));
        $this->assertTrue($perms->canRead($viewer, $nested));
        $this->assertFalse($perms->canWrite($viewer, $nested));

        DrivePermission::query()->create([
            'drive_item_id' => $folder->id,
            'user_id' => $guest->id,
            'granted_by' => $owner->id,
            'can_read' => true,
            'can_comment' => true,
            'can_write' => false,
            'can_upload' => false,
            'can_share' => false,
        ]);

        $this->assertTrue($perms->canRead($guest, $nested->fresh()));
        $this->assertTrue($perms->canComment($guest, $nested->fresh()));
        $this->assertFalse($perms->canWrite($guest, $nested->fresh()));
    }

    public function test_document_creation_revisions_and_restore(): void
    {
        $user = User::factory()->create();
        $storage = app(DriveStorageService::class);
        $docs = app(DriveDocumentService::class);

        $team = $storage->personalTeamFor($user);
        $item = $docs->createDocument($team, $user, 'Project Brief', 'html', '<p>Initial draft</p>');

        $this->assertNotNull($item->document);
        $this->assertCount(1, $item->document->revisions);

        $docs->saveContent($item->document, $user, '<p>Updated draft</p>', true, 'Milestone 1');
        $revisions = $item->document->revisions()->get();
        $this->assertCount(2, $revisions);

        $v1 = $revisions->last();
        $restored = $docs->restoreRevision($item->document, $v1, $user);
        $this->assertSame('<p>Initial draft</p>', $restored->content);
        $this->assertCount(3, $restored->revisions()->get());
    }
}
