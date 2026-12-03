<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class ExportSheet
{
    /**
     * @param  list<string>  $columns
     * @param  list<int>  $widths
     * @param  iterable<list<ExportCell>>  $rows
     * @param  list<list<ExportCell>>  $footer
     */
    public function __construct(
        public string $name,
        public array $columns,
        public array $widths,
        public iterable $rows,
        public array $footer = [],
    ) {}
}
