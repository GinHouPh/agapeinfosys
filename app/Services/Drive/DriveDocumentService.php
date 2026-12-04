<?php

namespace App\Services\Drive;

use App\Enums\Drive\DriveItemType;
use App\Models\Drive\DriveDocument;
use App\Models\Drive\DriveDocumentRevision;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveTeam;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DriveDocumentService
{
    public function __construct(
        private readonly DriveActivityService $activity,
    ) {}

    public function createDocument(
        DriveTeam $team,
        User $user,
        string $title,
        string $format = 'html',
        string $content = '',
        ?DriveItem $parent = null,
    ): DriveItem {
        return DB::transaction(function () use ($team, $user, $title, $format, $content, $parent): DriveItem {
            $item = DriveItem::query()->create([
                'drive_team_id' => $team->id,
                'parent_id' => $parent?->id,
                'owner_id' => $user->id,
                'type' => DriveItemType::Document,
                'name' => trim($title) !== '' ? trim($title) : 'Untitled Document',
                'slug' => Str::slug($title ?: 'untitled-document'),
                'mime_type' => $format === 'markdown' ? 'text/markdown' : 'text/html',
                'extension' => $format === 'markdown' ? 'md' : 'html',
                'size_bytes' => strlen($content),
            ]);

            $document = DriveDocument::query()->create([
                'drive_item_id' => $item->id,
                'format' => $format,
                'content' => $content,
                'word_count' => $this->countWords($content),
                'last_edited_by' => $user->id,
            ]);

            DriveDocumentRevision::query()->create([
                'drive_document_id' => $document->id,
                'version_number' => 1,
                'title' => 'Initial version',
                'content' => $content,
                'is_manual' => true,
                'created_by' => $user->id,
                'created_at' => now(),
            ]);

            $this->activity->log($item, $user, 'create', null, $item->name);

            return $item->load('document');
        });
    }

    public function saveContent(
        DriveDocument $document,
        User $user,
        string $content,
        bool $createManualSnapshot = false,
        ?string $snapshotTitle = null,
    ): DriveDocument {
        return DB::transaction(function () use ($document, $user, $content, $createManualSnapshot, $snapshotTitle): DriveDocument {
            $previousContent = (string) $document->content;
            $wordCount = $this->countWords($content);

            $document->update([
                'content' => $content,
                'word_count' => $wordCount,
                'last_edited_by' => $user->id,
            ]);

            $document->item->update([
                'size_bytes' => strlen($content),
            ]);

            $latestVersion = (int) ($document->revisions()->max('version_number') ?? 0);
            $significantDelta = abs(strlen($content) - strlen($previousContent)) >= 200;

            if ($createManualSnapshot || $significantDelta || $latestVersion === 0) {
                DriveDocumentRevision::query()->create([
                    'drive_document_id' => $document->id,
                    'version_number' => $latestVersion + 1,
                    'title' => $snapshotTitle,
                    'content' => $content,
                    'is_manual' => $createManualSnapshot,
                    'created_by' => $user->id,
                    'created_at' => now(),
                ]);
            }

            $this->activity->log($document->item, $user, 'edit', null, null, ['word_count' => $wordCount]);

            return $document->fresh();
        });
    }

    public function restoreRevision(DriveDocument $document, DriveDocumentRevision $revision, User $user): DriveDocument
    {
        return $this->saveContent(
            $document,
            $user,
            (string) $revision->content,
            true,
            'Restored from v'.$revision->version_number,
        );
    }

    private function countWords(string $content): int
    {
        $plain = trim(strip_tags($content));
        if ($plain === '') {
            return 0;
        }

        return str_word_count($plain);
    }
}
