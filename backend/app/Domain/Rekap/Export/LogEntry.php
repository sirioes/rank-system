<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class LogEntry
{
    public function __construct(
        public string $cabang,
        public int $baris,
        public string $keterangan,
        public string $isiAsli,
    ) {}
}
