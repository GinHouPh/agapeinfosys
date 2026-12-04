<?php

namespace App\Http\Controllers;

use App\Models\Drive\DriveItem;
use App\Models\Drive\DriveShareLink;
use App\Services\Drive\DriveStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DrivePublicShareController extends Controller
{
    public function __construct(
        private readonly DriveStorageService $storage,
    ) {}

    public function show(Request $request, string $token): View
    {
        $link = DriveShareLink::query()
            ->with(['item.document', 'item.children' => fn ($q) => $q->where('is_trashed', false)->orderBy('name')])
            ->where('token', $token)
            ->firstOrFail();

        abort_unless($link->isAccessible() && ! $link->item->is_trashed, 404);

        if ($link->requiresPassword() && ! $this->isUnlocked($request, $link)) {
            return view('drive.public-password', ['link' => $link]);
        }

        $link->increment('view_count');

        return view('drive.public-share', [
            'link' => $link,
            'item' => $link->item,
        ]);
    }

    public function unlock(Request $request, string $token): RedirectResponse
    {
        $link = DriveShareLink::query()->where('token', $token)->firstOrFail();
        abort_unless($link->isAccessible(), 404);

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if ($link->password_hash !== null && ! Hash::check($validated['password'], $link->password_hash)) {
            return back()->withErrors(['password' => 'Incorrect password for this share link.']);
        }

        $request->session()->put($this->sessionKey($link), true);

        return redirect()->route('drive.public.show', $token);
    }

    public function download(Request $request, string $token, ?DriveItem $child = null): StreamedResponse|BinaryFileResponse|Response
    {
        $link = DriveShareLink::query()->with('item.document')->where('token', $token)->firstOrFail();
        abort_unless($link->isAccessible() && ! $link->item->is_trashed, 404);
        abort_unless($link->access_level->allowsDownload(), 403);

        if ($link->requiresPassword()) {
            abort_unless($this->isUnlocked($request, $link), 403);
        }

        $target = $link->item;
        if ($child !== null) {
            abort_unless($link->item->isFolder() && $child->parent_id === $link->item->id && ! $child->is_trashed, 404);
            $target = $child;
        }

        $link->increment('download_count');

        if ($target->isFolder()) {
            $zipPath = $this->storage->buildZipArchive([$target]);

            return response()->download($zipPath, $target->name.'.zip')->deleteFileAfterSend(true);
        }

        if ($target->isDocument() && $target->document !== null) {
            $ext = $target->document->format === 'markdown' ? 'md' : 'html';

            return response((string) $target->document->content, 200, [
                'Content-Type' => $target->document->format === 'markdown' ? 'text/markdown' : 'text/html',
                'Content-Disposition' => 'attachment; filename="'.$target->name.'.'.$ext.'"',
            ]);
        }

        abort_if($target->storage_path === null || ! Storage::disk($target->storage_disk)->exists($target->storage_path), 404);

        return Storage::disk($target->storage_disk)->download($target->storage_path, $target->name);
    }

    private function isUnlocked(Request $request, DriveShareLink $link): bool
    {
        return (bool) $request->session()->get($this->sessionKey($link), false);
    }

    private function sessionKey(DriveShareLink $link): string
    {
        return 'drive_share_unlocked_'.$link->id;
    }
}
