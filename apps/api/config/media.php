<?php

return [
    // "public" locally; an S3-compatible disk behind a CDN in production.
    'disk' => env('MEDIA_DISK', 'public'),

    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 12288),

    // Longest edge in pixels. Generated largest first.
    'variants' => [
        'post' => ['full' => 2048, 'medium' => 1080, 'thumb' => 360],
        'avatar' => ['full' => 512, 'medium' => 256, 'thumb' => 96],
    ],

    'webp_quality' => 80,
];
