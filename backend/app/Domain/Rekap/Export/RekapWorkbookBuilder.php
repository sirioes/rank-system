<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

use Generator;

final class RekapWorkbookBuilder
{
    public const string TOTAL_LABEL = 'TOTAL';

    private const array RANKING_COLUMNS = ['Rank', 'Telp', 'Nama', 'Total Belanja'];

    private const array RANKING_WIDTHS = [7, 16, 32, 18];

    private const int CABANG_COLUMN_WIDTH = 16;

    private const array LOG_COLUMNS = ['Baris', 'Keterangan', 'Isi Asli'];

    private const array LOG_WIDTHS = [8, 40, 80];

    private const string CABANG_COLUMN = 'Cabang';

    private const int CABANG_LOG_WIDTH = 24;

    /**
     * @var list<ExportSheet>
     */
    private array $sheets = [];

    private readonly SheetNames $names;

    public function __construct()
    {
        $this->names = new SheetNames;
    }

    /**
     * @param  iterable<RankingEntry>  $entries
     * @param  list<string>  $cabangColumns
     * @param  list<int>  $cabangTotalsScaled
     */
    public function addRanking(
        string $title,
        iterable $entries,
        int $totalScaled,
        array $cabangColumns = [],
        array $cabangTotalsScaled = [],
    ): self {
        $this->sheets[] = new ExportSheet(
            $this->names->allocate($title),
            [...self::RANKING_COLUMNS, ...$cabangColumns],
            [...self::RANKING_WIDTHS, ...array_fill(0, count($cabangColumns), self::CABANG_COLUMN_WIDTH)],
            $this->rankingRows($entries),
            [
                [],
                [
                    new TextCell(self::TOTAL_LABEL),
                    new EmptyCell,
                    new EmptyCell,
                    new NominalCell($totalScaled),
                    ...array_map(static fn (int $scaled): NominalCell => new NominalCell($scaled), $cabangTotalsScaled),
                ],
            ],
        );

        return $this;
    }

    /**
     * @param  iterable<LogEntry>  $entries
     */
    public function addLog(string $title, iterable $entries, bool $withCabang): self
    {
        $this->sheets[] = new ExportSheet(
            $this->names->allocate($title),
            $withCabang ? [self::CABANG_COLUMN, ...self::LOG_COLUMNS] : self::LOG_COLUMNS,
            $withCabang ? [self::CABANG_LOG_WIDTH, ...self::LOG_WIDTHS] : self::LOG_WIDTHS,
            $this->logRows($entries, $withCabang),
        );

        return $this;
    }

    public function build(): Workbook
    {
        return new Workbook($this->sheets);
    }

    /**
     * @param  iterable<RankingEntry>  $entries
     * @return Generator<int, list<ExportCell>, mixed, void>
     */
    private function rankingRows(iterable $entries): Generator
    {
        foreach ($entries as $entry) {
            yield [
                new IntegerCell($entry->rank),
                new TelpCell($entry->telp),
                new TextCell($entry->nama),
                new NominalCell($entry->totalScaled),
                ...array_map(
                    static fn (?int $scaled): ExportCell => $scaled === null ? new EmptyCell : new NominalCell($scaled),
                    $entry->perCabangScaled,
                ),
            ];
        }
    }

    /**
     * @param  iterable<LogEntry>  $entries
     * @return Generator<int, list<ExportCell>, mixed, void>
     */
    private function logRows(iterable $entries, bool $withCabang): Generator
    {
        foreach ($entries as $entry) {
            $cells = [new IntegerCell($entry->baris), new TextCell($entry->keterangan), new TextCell($entry->isiAsli)];

            yield $withCabang ? [new TextCell($entry->cabang), ...$cells] : $cells;
        }
    }
}
