<?php

namespace App\Enums\Drive;

enum DriveShareAccess: string
{
    case View = 'view';
    case Download = 'download';
    case Comment = 'comment';
    case Edit = 'edit';

    public function label(): string
    {
        return match ($this) {
            self::View => 'View Only',
            self::Download => 'View & Download',
            self::Comment => 'Comment',
            self::Edit => 'Edit',
        };
    }

    public function allowsDownload(): bool
    {
        return match ($this) {
            self::Download, self::Comment, self::Edit => true,
            self::View => false,
        };
    }
}
