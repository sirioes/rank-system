<?php

declare(strict_types=1);

use App\Http\Documentation\ApiErrorResponseExtension;

return [
    'api_path' => 'api/v1',
    'extensions' => [ApiErrorResponseExtension::class],
];
