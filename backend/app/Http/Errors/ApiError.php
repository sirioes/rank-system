<?php

declare(strict_types=1);

namespace App\Http\Errors;

use Illuminate\Http\JsonResponse;

final readonly class ApiError
{
    public function __construct(
        public int $status,
        public string $code,
        public string $detail,
    ) {}

    public function toResponse(): JsonResponse
    {
        return new JsonResponse(['detail' => $this->detail, 'code' => $this->code], $this->status);
    }
}
