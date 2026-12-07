<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use App\Domain\Rekap\Reading\SpreadsheetSource;
use App\Domain\Rekap\Reading\SpreadsheetUnreadableException;
use ErrorException;
use Generator;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyFactoryInterface;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;

final class OpenSpoutSource implements SpreadsheetSource
{
    public function __construct(
        private readonly CachingStrategyFactoryInterface $sharedStringsCaching = new SharedStringsCaching,
    ) {}

    /**
     * @return Generator<int, Generator<int, list<string|int|float|bool|null>, mixed, void>, mixed, void>
     */
    public function sheets(string $path): Generator
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true), $this->sharedStringsCaching);

        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                yield $this->rows($sheet);
            }
        } catch (OpenSpoutException|ErrorException $exception) {
            throw SpreadsheetUnreadableException::because($exception);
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
        try {
            foreach ($sheet->getRowIterator() as $row) {
                yield ++$rowNo => array_values(array_map(OpenSpoutCellValue::of(...), $row->cells));
            }
        } catch (OpenSpoutException|ErrorException $exception) {
            throw SpreadsheetUnreadableException::because($exception);
        }
    }
}
