<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

final readonly class LogItem
{
    public function __construct(
        public int $rowNo,
        public string $keterangan,
        public string $isiAsli,
        public bool $dilewati,
    ) {}
}
