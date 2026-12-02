<?php

namespace App\Enums;

enum DraftSource: string
{
    case Telegram = 'telegram';
    case Whatsapp = 'whatsapp';
    case Web = 'web';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::Whatsapp => 'WhatsApp',
            self::Web => 'Web',
        };
    }
}
