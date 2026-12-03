<?php

declare(strict_types=1);

namespace App\Application\Cabang;

interface SpreadsheetInspector
{
    public function fitsUncompressed(string $path, int $maxBytes): bool;
}
