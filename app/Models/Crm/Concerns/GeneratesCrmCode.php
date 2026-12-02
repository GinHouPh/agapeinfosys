<?php

namespace App\Models\Crm\Concerns;

use Illuminate\Support\Str;

/**
 * Generates unique prefixed codes (e.g. LEAD-A1B2C3) for CRM records.
 */
trait GeneratesCrmCode
{
    protected static function bootGeneratesCrmCode(): void
    {
        static::creating(function (self $model): void {
            $column = $model->crmCodeColumn ?? 'code';

            if (! empty($model->{$column})) {
                return;
            }

            $prefix = $model->crmCodePrefix ?? 'CRM';

            do {
                $code = $prefix.'-'.Str::upper(Str::random(6));
            } while (static::query()->where($column, $code)->exists());

            $model->{$column} = $code;
        });
    }
}
