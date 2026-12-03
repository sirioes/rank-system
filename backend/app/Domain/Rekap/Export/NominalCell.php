<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class NominalCell implements ExportCell
{
    public function __construct(public int $scaled) {}
}
