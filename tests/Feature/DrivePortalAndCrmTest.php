<?php

namespace Tests\Feature;

use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Drive\DrivePermission;
use App\Models\User;
use App\Services\Drive\DriveStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DrivePortalAndCrmTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_sees_crm_linked_folder_and_cannot_access_unshared_items(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);
        $client = User::factory()->create(['is_admin' => false, 'email' => 'client@acme.test']);
        $otherClient = User::factory()->create(['is_admin' => false, 'email' => 'other@example.test']);

        $company = CrmCompany::query()->create(['name' => 'Acme Corp']);
        CrmContact::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Client',
            'email' => 'client@acme.test',
            'company_id' => $company->id,
            'user_id' => $client->id,
        ]);

        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($admin);
        $sharedFolder = $storage->createFolder($team, $admin, 'Acme Deliverables');
        $deliverable = $storage->uploadFile($team, $admin, UploadedFile::fake()->create('handoff.pdf', 15), $sharedFolder);
        $privateFile = $storage->uploadFile($team, $admin, UploadedFile::fake()->create('internal-only.pdf', 10));

        $this->actingAs($admin)->post(route('admin.drive.crm.store', $sharedFolder), [
            'entity_type' => 'company',
            'entity_id' => $company->id,
        ])->assertRedirect();

        // Client sees Acme Deliverables in portal
        $this->actingAs($client)->get(route('dashboard.drive.index'))
            ->assertOk()
            ->assertSee('Acme Deliverables')
            ->assertDontSee('internal-only.pdf');

        // Client can open folder & download deliverable
        $this->actingAs($client)->get(route('dashboard.drive.folder', $sharedFolder))
            ->assertOk()
            ->assertSee('handoff.pdf');

        $this->actingAs($client)->get(route('dashboard.drive.download', $deliverable))
            ->assertOk();

        // Client cannot download unshared private file
        $this->actingAs($client)->get(route('dashboard.drive.download', $privateFile))
            ->assertForbidden();

        // Other client cannot see Acme Deliverables
        $this->actingAs($otherClient)->get(route('dashboard.drive.folder', $sharedFolder))
            ->assertForbidden();
    }

    public function test_client_can_upload_to_folder_with_upload_permission(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);
        $client = User::factory()->create(['is_admin' => false]);

        $storage = app(DriveStorageService::class);
        $team = $storage->personalTeamFor($admin);
        $folder = $storage->createFolder($team, $admin, 'Client Uploads');

        DrivePermission::query()->create([
            'drive_item_id' => $folder->id,
            'user_id' => $client->id,
            'granted_by' => $admin->id,
            'can_read' => true,
            'can_comment' => true,
            'can_write' => false,
            'can_upload' => true,
            'can_share' => false,
        ]);

        $this->actingAs($client)->post(route('dashboard.drive.upload', $folder), [
            'file' => UploadedFile::fake()->create('client-brief.pdf', 12),
        ])->assertRedirect();

        $this->assertDatabaseHas('drive_items', [
            'parent_id' => $folder->id,
            'name' => 'client-brief.pdf',
            'owner_id' => $client->id,
        ]);
    }
}
