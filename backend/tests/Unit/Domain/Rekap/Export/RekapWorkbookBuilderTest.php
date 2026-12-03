<?php

declare(strict_types=1);

use App\Domain\Rekap\Export\EmptyCell;
use App\Domain\Rekap\Export\IntegerCell;
use App\Domain\Rekap\Export\LogEntry;
use App\Domain\Rekap\Export\NominalCell;
use App\Domain\Rekap\Export\RankingEntry;
use App\Domain\Rekap\Export\RekapWorkbookBuilder;
use App\Domain\Rekap\Export\TelpCell;
use App\Domain\Rekap\Export\TextCell;

it('builds a ranking sheet with a total row', function (): void {
    $workbook = (new RekapWorkbookBuilder)
        ->addRanking('Ranking', [new RankingEntry(1, '081200000001', '=1+1', 15000000)], 15000000)
        ->build();
    $sheet = $workbook->sheets[0];

    expect($sheet->name)->toBe('Ranking')
        ->and($sheet->columns)->toBe(['Rank', 'Telp', 'Nama', 'Total Belanja'])
        ->and(iterator_to_array($sheet->rows, false))->toEqual([[
            new IntegerCell(1), new TelpCell('081200000001'), new TextCell('=1+1'), new NominalCell(15000000),
        ]])
        ->and($sheet->footer)->toEqual([
            [],
            [new TextCell('TOTAL'), new EmptyCell, new EmptyCell, new NominalCell(15000000)],
        ]);
});

it('adds one column per cabang and leaves missing amounts empty', function (): void {
    $workbook = (new RekapWorkbookBuilder)
        ->addRanking(
            'Gabungan',
            [new RankingEntry(1, '081200000001', 'Satu', 300, [100, null])],
            300,
            ['Cabang A', 'Cabang B'],
            [100, 200],
        )
        ->build();
    $sheet = $workbook->sheets[0];

    expect($sheet->columns)->toBe(['Rank', 'Telp', 'Nama', 'Total Belanja', 'Cabang A', 'Cabang B'])
        ->and(iterator_to_array($sheet->rows, false)[0])->toEqual([
            new IntegerCell(1), new TelpCell('081200000001'), new TextCell('Satu'),
            new NominalCell(300), new NominalCell(100), new EmptyCell,
        ])
        ->and($sheet->footer[1])->toEqual([
            new TextCell('TOTAL'), new EmptyCell, new EmptyCell,
            new NominalCell(300), new NominalCell(100), new NominalCell(200),
        ]);
});

it('allocates sheet names in order so later duplicates get a suffix', function (): void {
    $workbook = (new RekapWorkbookBuilder)
        ->addRanking('Gabungan', [], 0)
        ->addRanking('gabungan', [], 0)
        ->addLog('Log', [new LogEntry('Cabang A', 2, 'telp tidak valid, dilewati', "telp='x'")], true)
        ->build();

    expect(array_map(fn ($sheet): string => $sheet->name, $workbook->sheets))
        ->toBe(['Gabungan', 'gabungan (2)', 'Log'])
        ->and($workbook->sheets[2]->columns)->toBe(['Cabang', 'Baris', 'Keterangan', 'Isi Asli'])
        ->and(iterator_to_array($workbook->sheets[2]->rows, false))->toEqual([[
            new TextCell('Cabang A'), new IntegerCell(2), new TextCell('telp tidak valid, dilewati'), new TextCell("telp='x'"),
        ]]);
});
