<?php

return [
    /*
    |--------------------------------------------------------------------------
    | File Serving Mode
    |--------------------------------------------------------------------------
    |
    | Supported: "auto", "litespeed", "php"
    | - "auto": uses X-LiteSpeed-Location when LiteSpeed is detected, else PHP BinaryFileResponse.
    | - "litespeed": always sends X-LiteSpeed-Location for published static files.
    | - "php": always streams via Symfony BinaryFileResponse (supports HTTP Range).
    |
    */
    'serve_mode' => env('MANUSCRIPT_SERVE_MODE', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | LiteSpeed Internal Location Prefix
    |--------------------------------------------------------------------------
    */
    'litespeed_prefix' => env('MANUSCRIPT_LITESPEED_PREFIX', '/storage/manuscripts'),

    /*
    |--------------------------------------------------------------------------
    | Chunked Upload Configuration
    |--------------------------------------------------------------------------
    */
    'chunk_size_bytes' => 1572864, // 1.5 MB per chunk (safely below PHP 4M/10M limits)
    'max_file_size_bytes' => 524288000, // 500 MB max per file
    'chunk_ttl_hours' => 12,
];
