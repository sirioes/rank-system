<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class TelpCell implements ExportCell
{
    public function __construct(public string $telp) {}
}
