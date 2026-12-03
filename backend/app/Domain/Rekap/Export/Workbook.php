<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class Workbook
{
    /**
     * @param  list<ExportSheet>  $sheets
     */
    public function __construct(public array $sheets) {}
}
