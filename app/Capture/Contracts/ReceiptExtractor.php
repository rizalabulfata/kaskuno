<?php

namespace App\Capture\Contracts;

use App\Capture\DTO\ReceiptData;
use App\Models\Attachment;

interface ReceiptExtractor
{
    public function extract(Attachment $attachment): ReceiptData;
}
