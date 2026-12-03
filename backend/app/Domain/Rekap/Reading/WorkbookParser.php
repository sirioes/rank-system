<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

use Generator;

final class WorkbookParser
{
    public function __construct(
        private readonly SpreadsheetSource $source,
        private readonly SheetParser $sheetParser = new SheetParser,
    ) {}

    /**
     * @return Generator<int, ParsedRow|LogItem, mixed, bool>
     */
    public function rows(string $path): Generator
    {
        $headerFound = false;
        foreach ($this->source->sheets($path) as $rows) {
            $headerFound = (yield from $this->sheetParser->parse($rows)) || $headerFound;
        }

        return $headerFound;
    }
}
