<?php

namespace App\Models\Crm\Concerns;

use App\Models\Crm\CrmNote;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasCrmNotes
{
    public function crmNotes(): MorphMany
    {
        return $this->morphMany(CrmNote::class, 'subject')
            ->orderByDesc('is_pinned')
            ->orderByDesc('id');
    }
}
