<?php

namespace App\Enums;

enum InboundMessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Command = 'command';
    case Callback = 'callback';
    case Unsupported = 'unsupported';
}
