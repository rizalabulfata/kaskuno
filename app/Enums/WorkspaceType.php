<?php

namespace App\Enums;

enum WorkspaceType: string
{
    case Personal = 'personal';
    case Family = 'family';
    case Group = 'group';
    case Event = 'event';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Pribadi',
            self::Family => 'Keluarga',
            self::Group => 'Grup',
            self::Event => 'Acara',
            self::Other => 'Lainnya',
        };
    }
}
