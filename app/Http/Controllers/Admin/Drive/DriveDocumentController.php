<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Http\Controllers\Controller;
use App\Models\Drive\DriveComment;
use App\Models\Drive\DriveDocumentRevision;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveTeam;
use App\Models\User;
use App\Services\Drive\DriveActivityService;
use App\Services\Drive\DriveDocumentService;
use App\Services\Drive\DrivePermissionService;
use App\Services\Drive\DriveStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DriveDocumentController extends Controller
{
    public function __construct(
        private readonly DriveDocumentService $documents,
        private readonly DrivePermissionService $permissions,
        private readonly DriveStorageService $storage,
        private readonly DriveActivityService $activity,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'team_id' => ['required', 'exists:drive_teams,id'],
            'parent_id' => ['nullable', 'exists:drive_items,id'],
            'title' => ['required', 'string', 'max:180'],
            'format' => ['required', 'in:html,markdown'],
        ]);

        $team = DriveTeam::query()->findOrFail($validated['team_id']);
        $parent = isset($validated['parent_id']) ? DriveItem::query()->findOrFail($validated['parent_id']) : null;

        if ($parent !== null) {
            abort_unless($this->permissions->canWrite($user, $parent), 403);
        } else {
            abort_unless($this->permissions->canWriteInTeam($user, $team), 403);
        }

        $item = $this->documents->createDocument(
            $team,
            $user,
            $validated['title'],
            $validated['format'],
            $validated['format'] === 'markdown' ? "# {$validated['title']}\n\n" : "<h1>{$validated['title']}</h1><p></p>",
            $parent,
        );

        return redirect()->route('admin.drive.documents.edit', $item)
            ->with('status', 'Document created.');
    }

    public function edit(Request $request, DriveItem $item): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($item->isDocument() && ! $item->is_trashed, 404);
        abort_unless($this->permissions->canRead($user, $item), 403);

        $this->storage->recordVisit($item, $user);

        $item->load([
            'document.revisions.creator',
            'document.lastEditor',
            'comments' => fn ($q) => $q->whereNull('parent_id')->with(['user', 'replies.user', 'resolver'])->latest('id'),
        ]);

        $caps = $this->permissions->resolve($user, $item);

        return view('admin.drive.document', [
            'item' => $item,
            'document' => $item->document,
            'canWrite' => $caps['write'],
            'canComment' => $caps['comment'],
        ]);
    }

    public function update(Request $request, DriveItem $item): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($item->isDocument() && $item->document !== null, 404);
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'content' => ['nullable', 'string'],
            'is_manual_snapshot' => ['nullable', 'boolean'],
            'snapshot_title' => ['nullable', 'string', 'max:120'],
        ]);

        if (! empty($validated['title']) && $validated['title'] !== $item->name) {
            $this->storage->rename($item, $user, $validated['title']);
        }

        $doc = $this->documents->saveContent(
            $item->document,
            $user,
            (string) ($validated['content'] ?? ''),
            (bool) ($validated['is_manual_snapshot'] ?? false),
            $validated['snapshot_title'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'saved_at' => now()->format('H:i:s'),
                'word_count' => $doc->word_count,
            ]);
        }

        return back()->with('status', 'Document saved.');
    }

    public function restore(Request $request, DriveItem $item, DriveDocumentRevision $revision): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($item->isDocument() && $item->document !== null, 404);
        abort_if($revision->drive_document_id !== $item->document->id, 404);
        abort_unless($this->permissions->canWrite($user, $item), 403);

        $this->documents->restoreRevision($item->document, $revision, $user);

        return back()->with('status', 'Restored version v'.$revision->version_number.'.');
    }

    public function storeComment(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canComment($user, $item), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'exists:drive_comments,id'],
        ]);

        DriveComment::query()->create([
            'drive_item_id' => $item->id,
            'user_id' => $user->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'body' => $validated['body'],
        ]);

        $this->activity->log($item, $user, 'comment');

        return back()->with('status', 'Comment added.');
    }

    public function toggleResolveComment(Request $request, DriveItem $item, DriveComment $comment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($comment->drive_item_id !== $item->id, 404);
        abort_unless($this->permissions->canComment($user, $item), 403);

        $comment->update([
            'resolved_at' => $comment->isResolved() ? null : now(),
            'resolved_by' => $comment->isResolved() ? null : $user->id,
        ]);

        return back()->with('status', $comment->isResolved() ? 'Comment resolved.' : 'Comment reopened.');
    }
}
