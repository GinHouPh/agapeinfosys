<?php

namespace App\Models\Crm\Concerns;

use App\Models\Crm\CrmSlaPolicy;
use App\Models\Crm\CrmStatusChangeLog;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

trait TracksCrmStatusAndSla
{
    public static function bootTracksCrmStatusAndSla(): void
    {
        static::creating(function (self $model): void {
            $model->status_changed_at = $model->status_changed_at ?? now();

            $targetType = $model->slaTargetType();
            if ($targetType !== null) {
                $priority = $model->priority instanceof \BackedEnum
                    ? $model->priority->value
                    : (string) ($model->priority ?? 'medium');

                $policy = CrmSlaPolicy::query()
                    ->where('target_type', $targetType)
                    ->where('is_active', true)
                    ->whereIn('priority', [$priority, 'medium'])
                    ->orderByRaw('CASE WHEN priority = ? THEN 0 ELSE 1 END', [$priority])
                    ->first();

                if ($policy) {
                    if ($targetType === 'ticket' && empty($model->sla_due_at)) {
                        $model->sla_due_at = now()->addMinutes($policy->resolution_minutes);
                    } elseif ($targetType !== 'ticket' && empty($model->first_response_due_at)) {
                        $model->first_response_due_at = now()->addMinutes($policy->first_response_minutes);
                    }
                }
            }
        });

        static::created(function (self $model): void {
            $field = $model->trackedStatusField();
            $current = $model->{$field};
            $value = $current instanceof \BackedEnum ? $current->value : (string) $current;

            if ($value !== '') {
                $model->statusLogs()->create([
                    'field_name' => $field,
                    'from_status' => null,
                    'to_status' => $value,
                    'duration_seconds' => null,
                    'changed_by' => auth()->id(),
                    'changed_at' => now(),
                ]);
            }
        });

        static::updating(function (self $model): void {
            $field = $model->trackedStatusField();
            if (! $model->isDirty($field)) {
                return;
            }

            $original = $model->getOriginal($field);
            $from = $original instanceof \BackedEnum ? $original->value : ($original !== null ? (string) $original : null);
            $current = $model->{$field};
            $to = $current instanceof \BackedEnum ? $current->value : (string) $current;

            $previousChangedAt = $model->getOriginal('status_changed_at')
                ? Carbon::parse($model->getOriginal('status_changed_at'))
                : $model->created_at;

            $duration = $previousChangedAt ? (int) max(0, $previousChangedAt->diffInSeconds(now())) : null;

            $model->status_changed_at = now();
            if ($model->first_responded_at === null && $from !== null && $from !== $to) {
                $model->first_responded_at = now();
            }

            $model->statusLogs()->create([
                'field_name' => $field,
                'from_status' => $from,
                'to_status' => $to,
                'duration_seconds' => $duration,
                'changed_by' => auth()->id(),
                'changed_at' => now(),
            ]);
        });
    }

    public function statusLogs(): MorphMany
    {
        return $this->morphMany(CrmStatusChangeLog::class, 'subject')->orderByDesc('id');
    }

    public function slaHealth(): string
    {
        $due = $this->slaTargetType() === 'ticket' ? $this->sla_due_at : $this->first_response_due_at;
        if ($due === null) {
            return 'none';
        }
        if ($this->first_responded_at !== null && $this->slaTargetType() !== 'ticket') {
            return 'met';
        }
        if ($this->slaTargetType() === 'ticket' && $this->resolved_at !== null) {
            return 'met';
        }
        if (now()->greaterThan($due)) {
            return 'breached';
        }
        if (now()->diffInMinutes($due, false) <= 60) {
            return 'due_soon';
        }

        return 'on_track';
    }

    protected function trackedStatusField(): string
    {
        return 'status';
    }

    protected function slaTargetType(): ?string
    {
        return null;
    }
}
