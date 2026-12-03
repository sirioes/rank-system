<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class IntegerCell implements ExportCell
{
    public function __construct(public int $value) {}
}
