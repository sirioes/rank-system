<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use App\Domain\Rekap\Reading\SpreadsheetSource;
use ErrorException;
use Generator;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;

final class OpenSpoutSource implements SpreadsheetSource
{
    /**
     * @return Generator<int, Generator<int, list<string|int|float|bool|null>, mixed, void>, mixed, void>
     */
    public function sheets(string $path): Generator
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = $this->rows($sheet);
                try {
                    yield $rows;
                } finally {
                    $this->exhaust($rows);
                }
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * @return Generator<int, list<string|int|float|bool|null>, mixed, void>
     */
    private function rows(Sheet $sheet): Generator
    {
        $rowNo = 0;
        foreach ($sheet->getRowIterator() as $row) {
            yield ++$rowNo => array_values(array_map(OpenSpoutCellValue::of(...), $row->cells));
        }
    }

    /**
     * @param  Generator<int, list<string|int|float|bool|null>, mixed, void>  $rows
     */
    private function exhaust(Generator $rows): void
    {
        try {
            while ($rows->valid()) {
                $rows->next();
            }
        } catch (OpenSpoutException|ErrorException) {
            return;
        }
    }
}
