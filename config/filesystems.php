<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app/private'),
            'serve'  => true,
            'throw'  => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        // ── Cloudflare R2 ─────────────────────────────────────────────────────
        // S3-compatible API. Configure credentials in .env.
        // Presigned URLs used for all file access — objects are private.
        'r2' => [
            'driver'   => 's3',
            'key'      => env('CLOUDFLARE_R2_ACCESS_KEY_ID'),
            'secret'   => env('CLOUDFLARE_R2_SECRET_ACCESS_KEY'),
            'region'   => env('CLOUDFLARE_R2_REGION', 'auto'),
            'bucket'   => env('CLOUDFLARE_R2_BUCKET', 'edusmart-files'),
            'endpoint' => env('CLOUDFLARE_R2_ENDPOINT'),
            'use_path_style_endpoint' => true,  // Required for R2
            'visibility' => 'private',
            'throw'    => true,
            // Presigned URL expiry (seconds)
            'url_expiry' => (int) env('FILE_URL_EXPIRY_SECONDS', 3600),
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

    // Upload constraints (applied in R2StorageService)
    'upload_max_size_kb' => (int) env('UPLOAD_MAX_SIZE_KB', 51200), // 50 MB

];
