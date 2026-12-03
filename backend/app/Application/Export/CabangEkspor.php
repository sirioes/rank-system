<?php

declare(strict_types=1);

namespace App\Application\Export;

final readonly class CabangEkspor
{
    public function __construct(
        public int $id,
        public string $nama,
        public int $totalScaled,
        public int $catatan,
    ) {}
}
