<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class PeringkatGuide
{
    public function __construct(
        public int $no,
        public string $telp,
        public string $nama,
        public int $totalScaled,
    ) {}
}
