<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class RankingEntry
{
    /**
     * @param  list<int|null>  $perCabangScaled
     */
    public function __construct(
        public int $rank,
        public string $telp,
        public string $nama,
        public int $totalScaled,
        public array $perCabangScaled = [],
    ) {}
}
