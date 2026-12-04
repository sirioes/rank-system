<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class DetailCabang
{
    public function __construct(
        public RingkasanCabang $ringkasan,
        public int $belanjaTertinggiScaled,
        public ?GuideTeratas $guideTeratas,
        public int $rowsOk,
        public int $rowsSkipped,
    ) {}
}
