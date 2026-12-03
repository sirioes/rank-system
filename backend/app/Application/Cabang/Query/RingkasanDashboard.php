<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class RingkasanDashboard
{
    public function __construct(
        public int $cabangTerunggah,
        public int $guideUnik,
        public int $totalScaled,
        public int $perluDicek,
    ) {}
}
