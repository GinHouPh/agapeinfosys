<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmProject;
use App\Models\Drive\DriveComment;
use App\Models\Drive\DriveCrmLink;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DrivePermission;
use App\Models\User;
use App\Services\Drive\DriveActivityService;
use App\Services\Drive\DrivePermissionService;
use App\Services\Drive\DriveStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DrivePortalController extends Controller
{
    public function __construct(
        private readonly DrivePermissionService $permissions,
        private readonly DriveStorageService $storage,
        private readonly DriveActivityService $activity,
    ) {}

    public function index(Request $request, ?DriveItem $folder = null): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($folder !== null) {
            abort_if($folder->is_trashed || ! $folder->isFolder(), 404);
            abort_unless($this->canClientRead($user, $folder), 403);

            $items = DriveItem::query()
                ->with(['owner', 'document'])
                ->where('parent_id', $folder->id)
                ->where('is_trashed', false)
                ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->paginate(30);

            return view('dashboard.drive.index', [
                'folder' => $folder,
                'items' => $items,
                'canUpload' => $this->permissions->canUpload($user, $folder),
            ]);
        }

        $accessibleIds = $this->clientRootItemIds($user);

        $items = DriveItem::query()
            ->with(['owner', 'document', 'crmLinks'])
            ->whereIn('id', $accessibleIds)
            ->where('is_trashed', false)
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->paginate(30);

        return view('dashboard.drive.index', [
            'folder' => null,
            'items' => $items,
            'canUpload' => false,
        ]);
    }

    public function download(Request $request, DriveItem $item): StreamedResponse|BinaryFileResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($item->is_trashed, 404);
        abort_unless($this->canClientRead($user, $item), 403);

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

    public function upload(Request $request, DriveItem $folder): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($folder->is_trashed || ! $folder->isFolder(), 404);
        abort_unless($this->permissions->canUpload($user, $folder), 403);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
        ]);

        try {
            $this->storage->uploadFile($folder->team, $user, $validated['file'], $folder);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'File uploaded.');
    }

    public function comment(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canComment($user, $item), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        DriveComment::query()->create([
            'drive_item_id' => $item->id,
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        $this->activity->log($item, $user, 'comment');

        return back()->with('status', 'Comment added.');
    }

    private function canClientRead(User $user, DriveItem $item): bool
    {
        if ($this->permissions->canRead($user, $item)) {
            return true;
        }

        $rootIds = $this->clientRootItemIds($user);
        $current = $item;
        $guard = 0;

        while ($current !== null && $guard < 30) {
            if (in_array($current->id, $rootIds, true)) {
                return true;
            }
            $current = $current->parent;
            $guard++;
        }

        return false;
    }

    /**
     * @return list<int>
     */
    private function clientRootItemIds(User $user): array
    {
        $directIds = DrivePermission::query()
            ->where('user_id', $user->id)
            ->where('can_read', true)
            ->pluck('drive_item_id')
            ->all();

        $contacts = CrmContact::query()
            ->where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->get(['id', 'company_id']);

        $companyIds = $contacts->pluck('company_id')->filter()->unique()->values()->all();
        $projectIds = $companyIds !== []
            ? CrmProject::query()->whereIn('company_id', $companyIds)->pluck('id')->all()
            : [];

        $crmIds = [];
        if ($companyIds !== []) {
            $crmIds = array_merge($crmIds, DriveCrmLink::query()
                ->where('linkable_type', CrmCompany::class)
                ->whereIn('linkable_id', $companyIds)
                ->pluck('drive_item_id')
                ->all());
        }
        if ($projectIds !== []) {
            $crmIds = array_merge($crmIds, DriveCrmLink::query()
                ->where('linkable_type', CrmProject::class)
                ->whereIn('linkable_id', $projectIds)
                ->pluck('drive_item_id')
                ->all());
        }

        return array_values(array_unique(array_map('intval', array_merge($directIds, $crmIds))));
    }
}
