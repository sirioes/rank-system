<?php

declare(strict_types=1);

namespace Tests\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

final class XlsxBuilder
{
    /**
     * @param  list<array{name: string, rows: list<list<Cell|string|int|float|bool|null>>}>  $sheets
     */
    public static function write(array $sheets, bool $sharedStrings = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rekap-test-');
        if ($path === false) {
            throw new RuntimeException('File sementara tidak dapat dibuat.');
        }

        $writer = new Writer(new Options(SHOULD_USE_INLINE_STRINGS: ! $sharedStrings));
        $writer->openToFile($path);
        foreach ($sheets as $index => $sheet) {
            $current = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $current->setName($sheet['name']);
            foreach ($sheet['rows'] as $values) {
                $writer->addRow(new Row(array_map(self::cell(...), $values)));
            }
        }
        $writer->close();

        return $path;
    }

    private static function cell(Cell|string|int|float|bool|null $value): Cell
    {
        return match (true) {
            $value instanceof Cell => $value,
            $value === null, $value === '' => new Cell\EmptyCell(null),
            is_string($value) => new Cell\StringCell($value),
            is_bool($value) => new Cell\BooleanCell($value),
            default => new Cell\NumericCell($value),
        };
    }
}
