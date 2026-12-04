<?php

namespace Tests\Feature;

use App\Models\Drive\DriveComment;
use App\Models\Drive\DriveItem;
use App\Models\User;
use App\Services\Drive\DriveStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriveDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_snapshot_restore_and_comment_on_document(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $team = app(DriveStorageService::class)->personalTeamFor($admin);

        $this->actingAs($admin)->post(route('admin.drive.documents.store'), [
            'team_id' => $team->id,
            'title' => 'Architecture Notes',
            'format' => 'markdown',
        ])->assertRedirect();

        $item = DriveItem::query()->where('name', 'Architecture Notes')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.drive.documents.edit', $item))
            ->assertOk()
            ->assertSee('Architecture Notes');

        $this->actingAs($admin)->patchJson(route('admin.drive.documents.update', $item), [
            'title' => 'Architecture Notes v2',
            'content' => '# Architecture Notes\n\nUpdated body',
            'is_manual_snapshot' => true,
            'snapshot_title' => 'Checkpoint A',
        ])->assertOk()->assertJsonPath('word_count', 5);

        $this->assertSame('Architecture Notes v2', $item->fresh()->name);

        $v1 = $item->document->revisions()->where('version_number', 1)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.drive.documents.restore', [$item, $v1]))
            ->assertRedirect();

        $this->actingAs($admin)->post(route('admin.drive.documents.comments.store', $item), [
            'body' => 'Please review section 2.',
        ])->assertRedirect();

        $comment = DriveComment::query()->where('drive_item_id', $item->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.drive.documents.comments.resolve', [$item, $comment]))
            ->assertRedirect();

        $this->assertNotNull($comment->fresh()->resolved_at);
    }
}
