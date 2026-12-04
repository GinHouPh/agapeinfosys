<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Http\Controllers\Controller;
use App\Models\Drive\DriveCrmLink;
use App\Models\Drive\DriveItem;
use App\Models\User;
use App\Services\Drive\DrivePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DriveCrmLinkController extends Controller
{
    public function __construct(
        private readonly DrivePermissionService $permissions,
    ) {}

    public function store(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);

        $validated = $request->validate([
            'entity_type' => ['required', 'in:company,project,deal,contract'],
            'entity_id' => ['required', 'integer', 'min:1'],
        ]);

        $class = DriveCrmLink::LINKABLE_TYPES[$validated['entity_type']];
        abort_unless($class::query()->where('id', $validated['entity_id'])->exists(), 404);

        DriveCrmLink::query()->firstOrCreate([
            'drive_item_id' => $item->id,
            'linkable_type' => $class,
            'linkable_id' => $validated['entity_id'],
        ], [
            'linked_by' => $user->id,
            'created_at' => now(),
        ]);

        return back()->with('status', 'Linked to CRM record.');
    }

    public function destroy(Request $request, DriveItem $item, DriveCrmLink $link): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);
        abort_if($link->drive_item_id !== $item->id, 404);

        $link->delete();

        return back()->with('status', 'CRM link removed.');
    }
}
