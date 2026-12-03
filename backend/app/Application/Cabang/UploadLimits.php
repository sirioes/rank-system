<?php

declare(strict_types=1);

namespace App\Application\Cabang;

final readonly class UploadLimits
{
    private const int BYTES_PER_MEGABYTE = 1048576;

    public function __construct(
        public int $maxUploadMegabytes,
        public int $maxUncompressedMegabytes,
        public int $maxRows,
    ) {}

    public function maxUploadBytes(): int
    {
        return $this->maxUploadMegabytes * self::BYTES_PER_MEGABYTE;
    }

    public function maxUncompressedBytes(): int
    {
        return $this->maxUncompressedMegabytes * self::BYTES_PER_MEGABYTE;
    }
}
