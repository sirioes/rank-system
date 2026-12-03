<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

interface SpreadsheetSource
{
    /**
     * @return iterable<int, iterable<int, list<string|int|float|bool|null>>>
     */
    public function sheets(string $path): iterable;
}
