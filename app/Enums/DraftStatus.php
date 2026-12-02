<?php

namespace App\Enums;

enum DraftStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Failed = 'failed';
}
