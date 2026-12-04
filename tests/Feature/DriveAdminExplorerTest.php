<?php

namespace Tests\Feature;

use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriveAdminExplorerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_create_folder_upload_rename_move_and_trash(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.drive.index'))
            ->assertOk()
            ->assertSee('My Drive');

        $team = $admin->refresh()->hasMany(DriveTeam::class, 'owner_id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.drive.folders.store'), [
            'team_id' => $team->id,
            'name' => 'Invoices',
        ])->assertRedirect();

        $folder = DriveItem::query()->where('name', 'Invoices')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.drive.upload'), [
            'team_id' => $team->id,
            'parent_id' => $folder->id,
            'files' => [UploadedFile::fake()->create('q4-invoice.pdf', 30, 'application/pdf')],
        ])->assertRedirect();

        $file = DriveItem::query()->where('name', 'q4-invoice.pdf')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.drive.items.rename', $file), [
            'name' => 'q4-final.pdf',
        ])->assertRedirect();
        $this->assertSame('q4-final.pdf', $file->fresh()->name);

        $this->actingAs($admin)->post(route('admin.drive.items.favourite', $file))
            ->assertRedirect();

        $this->actingAs($admin)->get(route('admin.drive.favourites'))
            ->assertOk()
            ->assertSee('q4-final.pdf');

        $this->actingAs($admin)->get(route('admin.drive.items.download', $file))
            ->assertOk();

        $this->actingAs($admin)->post(route('admin.drive.items.trash', $file))
            ->assertRedirect();
        $this->assertTrue($file->fresh()->is_trashed);

        $this->actingAs($admin)->get(route('admin.drive.trash'))
            ->assertOk()
            ->assertSee('q4-final.pdf');
    }

    public function test_admin_can_create_team_drive_and_manage_members(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);

        $this->actingAs($admin)->post(route('admin.drive.teams.store'), [
            'name' => 'Client Ops',
            'quota_mb' => 2048,
        ])->assertRedirect();

        $team = DriveTeam::query()->where('name', 'Client Ops')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.drive.teams.members.add', $team), [
            'user_id' => $member->id,
            'role' => 'member',
        ])->assertRedirect();

        $this->assertDatabaseHas('drive_team_members', [
            'drive_team_id' => $team->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);
    }
}
