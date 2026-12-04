<?php

namespace App\Services\Drive;

use App\Models\Drive\DriveActivityLog;
use App\Models\Drive\DriveItem;
use App\Models\User;

class DriveActivityService
{
    /**
     * Record an immutable activity log entry for a Drive item.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        DriveItem $item,
        ?User $user,
        string $action,
        ?string $oldValue = null,
        ?string $newValue = null,
        array $metadata = [],
    ): DriveActivityLog {
        return DriveActivityLog::query()->create([
            'drive_item_id' => $item->id,
            'user_id' => $user?->id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'metadata' => $metadata !== [] ? $metadata : null,
            'created_at' => now(),
        ]);
    }
}
