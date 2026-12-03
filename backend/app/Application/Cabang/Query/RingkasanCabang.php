<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

use DateTimeImmutable;

final readonly class RingkasanCabang
{
    public function __construct(
        public int $id,
        public string $nama,
        public string $filename,
        public DateTimeImmutable $uploadedAt,
        public int $guide,
        public int $totalScaled,
        public int $catatan,
    ) {}
}
