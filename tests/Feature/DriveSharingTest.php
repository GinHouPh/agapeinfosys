<?php

namespace Tests\Feature;

use App\Models\Drive\DriveShareLink;
use App\Models\User;
use App\Services\Drive\DriveStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriveSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_grant_user_permission_and_revoke(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $colleague = User::factory()->create(['is_admin' => false]);

        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($admin);
        $file = $storage->uploadFile($team, $admin, UploadedFile::fake()->create('roadmap.pdf', 15));

        $this->actingAs($admin)->post(route('admin.drive.share.permissions.store', $file), [
            'target_type' => 'user',
            'user_id' => $colleague->id,
            'can_read' => 1,
            'can_comment' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('drive_permissions', [
            'drive_item_id' => $file->id,
            'user_id' => $colleague->id,
            'can_read' => true,
            'can_comment' => true,
        ]);

        $perm = $file->permissions()->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.drive.share.permissions.destroy', [$file, $perm]))
            ->assertRedirect();

        $this->assertDatabaseMissing('drive_permissions', ['id' => $perm->id]);
    }

    public function test_public_share_link_with_password_and_download(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($admin);
        $file = $storage->uploadFile($team, $admin, UploadedFile::fake()->create('brochure.pdf', 25, 'application/pdf'));

        $this->actingAs($admin)->post(route('admin.drive.share.links.store', $file), [
            'access_level' => 'download',
            'password' => 'secret123',
        ])->assertRedirect();

        $link = DriveShareLink::query()->where('drive_item_id', $file->id)->firstOrFail();

        // Password prompt when not unlocked
        $this->get(route('drive.public.show', $link->token))
            ->assertOk()
            ->assertSee('Password Required');

        // Download blocked before unlock
        $this->get(route('drive.public.download', $link->token))
            ->assertForbidden();

        // Unlock with correct password
        $this->post(route('drive.public.unlock', $link->token), ['password' => 'secret123'])
            ->assertRedirect(route('drive.public.show', $link->token));

        $this->get(route('drive.public.show', $link->token))
            ->assertOk()
            ->assertSee('brochure.pdf');

        $this->get(route('drive.public.download', $link->token))
            ->assertOk();

        $this->assertSame(1, $link->fresh()->download_count);
    }

    public function test_expired_or_revoked_share_link_returns_404(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($admin);
        $file = $storage->uploadFile($team, $admin, UploadedFile::fake()->create('old.txt', 5));

        $link = DriveShareLink::query()->create([
            'drive_item_id' => $file->id,
            'created_by' => $admin->id,
            'access_level' => 'view',
            'expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        $this->get(route('drive.public.show', $link->token))->assertNotFound();
    }
}
