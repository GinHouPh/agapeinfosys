<?php

namespace App\Models\Erp\Concerns;

use Illuminate\Support\Str;

/**
 * Generates unique prefixed document numbers (e.g. SINV-0001) for ERP records.
 */
trait GeneratesErpCode
{
    protected static function bootGeneratesErpCode(): void
    {
        static::creating(function (self $model): void {
            $column = $model->erpCodeColumn ?? 'code';

            if (! empty($model->{$column})) {
                return;
            }

            $prefix = $model->erpCodePrefix ?? 'ERP';
            $nextNumber = (int) static::query()->max('id') + 1;

            do {
                $code = $prefix.'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
                if (static::query()->where($column, $code)->exists()) {
                    $code = $prefix.'-'.Str::upper(Str::random(6));
                }
                $nextNumber++;
            } while (static::query()->where($column, $code)->exists());

            $model->{$column} = $code;
        });
    }
}
