<?php

namespace App\Enums\Drive;

enum DriveItemType: string
{
    case Folder = 'folder';
    case File = 'file';
    case Document = 'document';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::Folder => 'Folder',
            self::File => 'File',
            self::Document => 'Document',
            self::Link => 'Link',
        };
    }
}
