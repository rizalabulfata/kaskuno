<?php

namespace App\Enums;

enum InboundMessageStatus: string
{
    case Received = 'received';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';
    case Ignored = 'ignored';
}
