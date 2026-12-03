<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

final readonly class ParsedRow
{
    public function __construct(
        public int $rowNo,
        public string $telp,
        public string $nama,
        public int $totalScaled,
    ) {}
}
