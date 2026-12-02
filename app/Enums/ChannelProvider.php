<?php

namespace App\Enums;

enum ChannelProvider: string
{
    case Telegram = 'telegram';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::Whatsapp => 'WhatsApp',
        };
    }
}
