<?php

return [
    'enabled' => (bool) env('CAPTURE_ENABLED', true),

    'queue' => env('CAPTURE_QUEUE', 'capture'),

    'ocr' => [
        'driver' => env('CAPTURE_OCR_DRIVER', 'fake'),
        'max_image_mb' => (int) env('CAPTURE_MAX_IMAGE_MB', 10),
    ],

    'limits' => [
        'ocr_per_user_per_day' => (int) env('CAPTURE_OCR_DAILY_LIMIT', 30),
        'max_identities_per_provider' => 3,
    ],

    'draft_ttl_hours' => (int) env('CAPTURE_DRAFT_TTL_HOURS', 24),

    'undo_minutes' => (int) env('CAPTURE_UNDO_MINUTES', 10),

    'auto_save_default' => null,

    'retention_days_default' => 30,
];
