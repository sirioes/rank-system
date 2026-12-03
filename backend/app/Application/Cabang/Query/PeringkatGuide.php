<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class PeringkatGuide
{
    public function __construct(
        public int $rank,
        public string $telp,
        public string $nama,
        public int $totalScaled,
    ) {}
}
