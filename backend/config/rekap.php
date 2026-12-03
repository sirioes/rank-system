<?php

declare(strict_types=1);

return [
    'max_upload_mb' => (int) env('MAX_UPLOAD_MB', 10),
    'max_uncompressed_mb' => (int) env('MAX_UNCOMPRESSED_MB', 256),
    'max_rows' => (int) env('MAX_ROWS', 1000000),
    'max_process_seconds' => (int) env('MAX_PROCESS_SECONDS', 300),
];
