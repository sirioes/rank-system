<?php

declare(strict_types=1);

use App\Domain\Rekap\Reading\SpreadsheetUnreadableException;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Style\Style;
use Tests\Support\XlsxBuilder;

/**
 * @return list<array<int, list<string|int|float|bool|null>>>
 */
function readSheets(string $path): array
{
    $sheets = [];
    foreach ((new OpenSpoutSource)->sheets($path) as $rows) {
        $sheet = [];
        foreach ($rows as $rowNo => $cells) {
            $sheet[$rowNo] = $cells;
        }
        $sheets[] = $sheet;
    }

    return $sheets;
}

it('numbers rows like excel including blank ones', function (): void {
    $path = XlsxBuilder::write([
        ['name' => 'Satu', 'rows' => [[], [], ['telp', 'total'], [], ['081200000001', 5000]]],
        ['name' => 'Dua', 'rows' => [['a']]],
    ]);

    try {
        expect(readSheets($path))->toBe([
            [1 => [], 2 => [], 3 => ['telp', 'total'], 4 => [], 5 => ['081200000001', 5000]],
            [1 => ['a']],
        ]);
    } finally {
        expect(unlink($path))->toBeTrue();
    }
});

it('converts cells to scalar values like openpyxl', function (): void {
    $time = (new Style)->withFormat('hh:mm:ss');
    $date = (new Style)->withFormat('yyyy-mm-dd');
    $path = XlsxBuilder::write([[
        'name' => 'Data',
        'rows' => [
            ['teks', 12, 1500.25, 81200000001.0, true, null, '', '=1+1', 'kosong di akhir'],
            [
                new DateTimeCell(new DateTimeImmutable('1899-12-30 12:00:00'), $time),
                new DateTimeCell(new DateTimeImmutable('1900-01-29'), $date),
                new DateTimeCell(new DateTimeImmutable('2024-05-06 07:08:09'), $date),
            ],
        ],
    ]]);

    try {
        expect(readSheets($path))->toBe([[
            1 => ['teks', 12, 1500.25, 81200000001, true, null, null, '=1+1', 'kosong di akhir'],
            2 => ['12:00:00', '1900-01-29 00:00:00', '2024-05-06 07:08:09', null, null, null, null, null, null],
        ]]);
    } finally {
        expect(unlink($path))->toBeTrue();
    }
});

it('releases the file once an early stopped reader is freed', function (): void {
    $path = XlsxBuilder::write([
        ['name' => 'Satu', 'rows' => [['a'], ['b'], ['c']]],
        ['name' => 'Dua', 'rows' => [['d'], ['e']]],
    ]);

    foreach ((new OpenSpoutSource)->sheets($path) as $rows) {
        foreach ($rows as $cells) {
            break;
        }
        break;
    }
    unset($rows, $cells);
    gc_collect_cycles();

    expect(unlink($path))->toBeTrue();
});

it('releases the file once a skipped sheet is freed', function (): void {
    $path = XlsxBuilder::write([
        ['name' => 'Satu', 'rows' => [['a'], ['b']]],
        ['name' => 'Dua', 'rows' => [['c']]],
    ]);

    $sheetCount = 0;
    foreach ((new OpenSpoutSource)->sheets($path) as $rows) {
        $sheetCount++;
    }

    unset($rows);
    gc_collect_cycles();

    expect($sheetCount)->toBe(2)
        ->and(unlink($path))->toBeTrue();
});

it('keeps the consumer error when the unread rest of a sheet is corrupt', function (): void {
    $path = XlsxBuilder::write([['name' => 'Data', 'rows' => array_fill(0, 30, ['isi'])]]);
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<row r="25"', '<rusak><row r="25"', $sheet));
    $zip->close();

    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    try {
        expect(function () use ($path): void {
            foreach ((new OpenSpoutSource)->sheets($path) as $rows) {
                foreach ($rows as $cells) {
                    throw new RuntimeException('dihentikan konsumen');
                }
            }
        })->toThrow(RuntimeException::class, 'dihentikan konsumen');
    } finally {
        restore_error_handler();
        gc_collect_cycles();
        expect(unlink($path))->toBeTrue();
    }
});

it('reports files it cannot open as unreadable spreadsheets', function (): void {
    $path = (string) tempnam(sys_get_temp_dir(), 'rekap-test-');
    file_put_contents($path, 'bukan file zip');

    try {
        expect(fn () => readSheets($path))->toThrow(SpreadsheetUnreadableException::class);
    } finally {
        expect(unlink($path))->toBeTrue();
    }
});

it('reports corrupt sheet data as an unreadable spreadsheet', function (): void {
    $path = XlsxBuilder::write([['name' => 'Data', 'rows' => array_fill(0, 30, ['isi'])]]);
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<row r="25"', '<rusak><row r="25"', $sheet));
    $zip->close();

    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    try {
        expect(fn () => readSheets($path))->toThrow(SpreadsheetUnreadableException::class);
    } finally {
        restore_error_handler();
        gc_collect_cycles();
        expect(unlink($path))->toBeTrue();
    }
});
