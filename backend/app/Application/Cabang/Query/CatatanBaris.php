<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class CatatanBaris
{
    public function __construct(
        public int $baris,
        public string $keterangan,
        public string $isiAsli,
    ) {}
}
