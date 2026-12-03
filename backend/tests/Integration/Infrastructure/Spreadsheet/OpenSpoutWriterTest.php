<?php

declare(strict_types=1);

use App\Domain\Rekap\Export\LogEntry;
use App\Domain\Rekap\Export\RankingEntry;
use App\Domain\Rekap\Export\RekapWorkbookBuilder;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use App\Infrastructure\Spreadsheet\OpenSpoutWriter;

/**
 * @return array{path: string, files: array<string, string>}
 */
function writeContoh(): array
{
    $workbook = (new RekapWorkbookBuilder)
        ->addRanking('Ranking', [
            new RankingEntry(1, '081200000001', '=1+1', 15000000),
            new RankingEntry(2, '081200000002', '', 12507500),
        ], 27507500)
        ->addLog('Log', [new LogEntry('Cabang', 3, 'telp tidak valid, dilewati', "telp='+62'")], false)
        ->build();

    $path = (string) tempnam(sys_get_temp_dir(), 'rekap-test-');
    (new OpenSpoutWriter)->write($workbook, $path);

    $zip = new ZipArchive;
    $zip->open($path);
    $files = [];
    foreach (['xl/worksheets/sheet1.xml', 'xl/worksheets/sheet2.xml', 'xl/styles.xml', 'xl/workbook.xml'] as $name) {
        $files[$name] = (string) $zip->getFromName($name);
    }
    $zip->close();

    return ['path' => $path, 'files' => $files];
}

it('writes text that looks like a formula as plain text', function (): void {
    ['path' => $path, 'files' => $files] = writeContoh();
    unlink($path);

    expect($files['xl/worksheets/sheet1.xml'])->toContain('=1+1')
        ->and(str_contains($files['xl/worksheets/sheet1.xml'], '<f>'))->toBeFalse();
});

it('styles the header, freezes the first row and formats numbers', function (): void {
    ['path' => $path, 'files' => $files] = writeContoh();
    unlink($path);

    expect($files['xl/worksheets/sheet1.xml'])->toContain('topLeftCell="A2"')
        ->and($files['xl/styles.xml'])->toContain('<fgColor rgb="FF305496"/>')
        ->toContain('<color rgb="FFFFFFFF"/>')
        ->toContain('<b/>')
        ->toContain('numFmtId="3"')
        ->toContain('numFmtId="49"')
        ->and($files['xl/workbook.xml'])->toContain('name="Ranking"')
        ->toContain('name="Log"');
});

it('writes values that read back like the ranking', function (): void {
    ['path' => $path] = writeContoh();

    $sheets = [];
    foreach ((new OpenSpoutSource)->sheets($path) as $rows) {
        $sheets[] = iterator_to_array($rows, false);
    }
    gc_collect_cycles();
    unlink($path);

    expect($sheets[0])->toBe([
        ['Rank', 'Telp', 'Nama', 'Total Belanja'],
        [1, '081200000001', '=1+1', 1500],
        [2, '081200000002', null, 1250.75],
        [],
        ['TOTAL', null, null, 2750.75],
    ])->and($sheets[1])->toBe([
        ['Baris', 'Keterangan', 'Isi Asli'],
        [3, 'telp tidak valid, dilewati', "telp='+62'"],
    ]);
});
