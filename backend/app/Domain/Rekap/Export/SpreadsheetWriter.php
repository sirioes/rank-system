<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

interface SpreadsheetWriter
{
    public function write(Workbook $workbook, string $target): void;
}
