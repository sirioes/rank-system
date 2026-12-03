<?php

declare(strict_types=1);

use App\Domain\Rekap\Reading\LogItem;
use App\Domain\Rekap\Reading\ParsedRow;
use App\Domain\Rekap\Reading\SheetParser;
use Tests\Support\InMemorySpreadsheetSource;

/**
 * @param  list<list<string|int|float|bool|null>>  $rows
 * @return list<ParsedRow|LogItem>
 */
function parseSheet(array $rows): array
{
    return iterator_to_array((new SheetParser)->parse(InMemorySpreadsheetSource::numbered($rows)), false);
}

/**
 * @return list<list<null>>
 */
function blankRows(int $count): array
{
    return array_fill(0, $count, []);
}

it('reads rows below a header found on row 15', function (): void {
    $items = parseSheet([
        ['Rekap Contoh'],
        ...blankRows(13),
        ['No', 'Nama Guide', 'Telp', 'Total Belanja'],
        [1, 'Guide Satu', '081200000001', 1500000],
        [],
        [2, '  Guide   Dua ', 81200000002, 'Rp 2.000.000'],
    ]);

    expect($items)->toEqual([
        new ParsedRow(16, '081200000001', 'Guide Satu', 15000000000),
        new ParsedRow(18, '081200000002', 'Guide Dua', 20000000000),
    ]);
});

it('scans only the first twenty rows for a header', function (): void {
    expect(parseSheet([...blankRows(20), ['telp', 'total'], ['081200000008', 5000]]))->toBe([])
        ->and(parseSheet([...blankRows(19), ['telp', 'total'], ['081200000007', 5000]]))
        ->toEqual([new ParsedRow(21, '081200000007', '', 50000000)])
        ->and(parseSheet([['nama', 'keterangan'], ['Contoh', '081200000009']]))->toBe([]);
});

it('stops reading a sheet once the header scan is over', function (): void {
    $consumed = 0;
    $rows = (function () use (&$consumed): Generator {
        for ($rowNo = 1; $rowNo <= 1000; $rowNo++) {
            $consumed = $rowNo;
            yield $rowNo => ['tanpa header'];
        }
    })();

    expect(iterator_to_array((new SheetParser)->parse($rows), false))->toBe([])
        ->and($consumed)->toBe(SheetParser::HEADER_SCAN + 1);
});

it('logs skipped and corrected rows before the row itself', function (): void {
    $items = parseSheet([
        ['nama', 'telp', 'total'],
        ['Pendek', '08120000', 1000],
        ['Sampah', '081200000001', 'abc'],
        ['Kecil', '081200000002', 250],
        ["O'Brien", null, '1,5'],
        [null, null, null],
    ]);

    expect($items)->toEqual([
        new LogItem(2, 'telp tidak valid, dilewati', "nama='Pendek' | telp='08120000' | total=1000", true),
        new LogItem(3, "total tidak dikenali: 'abc', dilewati", "nama='Sampah' | telp='081200000001' | total='abc'", true),
        new LogItem(4, '250 dikali 1000 -> 250000', "nama='Kecil' | telp='081200000002' | total=250", false),
        new ParsedRow(4, '081200000002', 'Kecil', 2500000000),
        new LogItem(5, 'telp tidak valid, dilewati', "nama=\"O'Brien\" | telp=None | total='1,5'", true),
    ]);
});

it('ignores rows whose mapped cells are empty', function (): void {
    $items = parseSheet([
        ['telp', 'catatan', 'total'],
        [null, 'hanya kolom lain', null],
        ['', '', ''],
        ['081200000001'],
        ['081200000002', null, 0],
    ]);

    expect($items)->toEqual([
        new ParsedRow(4, '081200000001', '', 0),
        new ParsedRow(5, '081200000002', '', 0),
    ]);
});

it('treats numeric and boolean cells like the legacy script', function (): void {
    $items = parseSheet([
        ['nama', 'telp', 'total'],
        [12, 81200000001.0, 1500.25],
        [true, true, 5000],
        [false, '081200000003', true],
        ['=1+1', '081200000004', 5000],
    ]);

    expect($items)->toEqual([
        new ParsedRow(2, '081200000001', '12', 15002500),
        new LogItem(3, 'telp tidak valid, dilewati', 'nama=True | telp=True | total=5000', true),
        new ParsedRow(4, '081200000003', '', 0),
        new ParsedRow(5, '081200000004', '=1+1', 50000000),
    ]);
});
