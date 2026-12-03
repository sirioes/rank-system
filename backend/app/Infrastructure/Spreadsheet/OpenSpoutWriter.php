<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use App\Domain\Rekap\Export\ExportCell;
use App\Domain\Rekap\Export\ExportSheet;
use App\Domain\Rekap\Export\IntegerCell;
use App\Domain\Rekap\Export\NominalCell;
use App\Domain\Rekap\Export\SpreadsheetWriter;
use App\Domain\Rekap\Export\TelpCell;
use App\Domain\Rekap\Export\TextCell;
use App\Domain\Rekap\Export\Workbook;
use App\Domain\Rekap\Ranking\Nominal;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

final class OpenSpoutWriter implements SpreadsheetWriter
{
    private const string HEADER_BACKGROUND = 'FF305496';

    private const string NOMINAL_FORMAT = '#,##0';

    private const string TEXT_FORMAT = '@';

    private const int FROZEN_ROW = 2;

    private const string FROZEN_COLUMN = 'A';

    private const int TEMPORARY_NAME_BYTES = 8;

    private readonly Style $header;

    private readonly Style $nominal;

    private readonly Style $textFormat;

    public function __construct()
    {
        $this->header = (new Style)
            ->withFontBold(true)
            ->withFontColor(Color::WHITE)
            ->withBackgroundColor(self::HEADER_BACKGROUND);
        $this->nominal = (new Style)->withFormat(self::NOMINAL_FORMAT);
        $this->textFormat = (new Style)->withFormat(self::TEXT_FORMAT);
    }

    public function write(Workbook $workbook, string $target): void
    {
        $writer = new Writer;
        $writer->openToFile($target);

        try {
            $written = [];
            foreach ($workbook->sheets as $index => $sheet) {
                $written[] = [$this->writeSheet($writer, $sheet, $index === 0), $sheet->name];
            }
            foreach ($written as [$current, $name]) {
                $current->setName($name);
            }
        } finally {
            $writer->close();
        }
    }

    private function writeSheet(Writer $writer, ExportSheet $sheet, bool $first): Sheet
    {
        $current = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
        $current->setName(bin2hex(random_bytes(self::TEMPORARY_NAME_BYTES)));
        $current->setSheetView((new SheetView)->withFreezeRow(self::FROZEN_ROW)->withFreezeColumn(self::FROZEN_COLUMN));
        foreach ($sheet->widths as $index => $width) {
            $current->setColumnWidth($width, $index + 1);
        }

        $writer->addRow(new Row(array_map(
            fn (string $column): Cell => $this->text($column, $this->header),
            $sheet->columns,
        )));
        foreach ($sheet->rows as $cells) {
            $writer->addRow($this->row($cells));
        }
        foreach ($sheet->footer as $cells) {
            $writer->addRow($this->row($cells));
        }

        return $current;
    }

    /**
     * @param  list<ExportCell>  $cells
     */
    private function row(array $cells): Row
    {
        return new Row(array_map($this->cell(...), $cells));
    }

    private function cell(ExportCell $cell): Cell
    {
        return match (true) {
            $cell instanceof TextCell => $this->text($cell->text),
            $cell instanceof TelpCell => $this->text($cell->telp, $this->textFormat),
            $cell instanceof NominalCell => new Cell\NumericCell(Nominal::fromScaled($cell->scaled), $this->nominal),
            $cell instanceof IntegerCell => new Cell\NumericCell($cell->value),
            default => new Cell\EmptyCell(null),
        };
    }

    private function text(string $text, ?Style $style = null): Cell
    {
        return $text === '' ? new Cell\EmptyCell(null) : new Cell\StringCell($text, $style);
    }
}
