<?php

declare(strict_types=1);

return [
    'max_upload_mb' => (int) env('MAX_UPLOAD_MB', 4),
    'max_uncompressed_mb' => (int) env('MAX_UNCOMPRESSED_MB', 512),
    'max_rows' => (int) env('MAX_ROWS', 1000000),
];
