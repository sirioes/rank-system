<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\ColumnFinder;

it('finds columns by alias in sheet order', function (): void {
    expect((new ColumnFinder)->find(['No', 'Nama_Guide', 'No  HP', 'Agen', 'TOTAL BELANJA']))
        ->toBe(['nama' => 1, 'telp' => 2, 'total' => 4]);
});

it('accepts every alias', function (string $telp, string $nama, string $total): void {
    expect((new ColumnFinder)->find([$telp, $nama, $total]))
        ->toBe(['telp' => 0, 'nama' => 1, 'total' => 2]);
})->with([
    ['telp', 'nama', 'total belanja'],
    ['Telepon', 'Nama Guide', 'Total'],
    ['NO TELP', 'name', 'belanja'],
    ['no telepon', 'nama g', 'total'],
    ['nomor hp', 'nama', 'total'],
    ['HP', 'nama', 'total'],
    ['phone', 'nama', 'total'],
]);

it('treats nama as optional', function (): void {
    expect((new ColumnFinder)->find(['telp', 'total']))->toBe(['telp' => 0, 'total' => 1]);
});

it('requires telp and total', function (): void {
    $finder = new ColumnFinder;

    expect($finder->find(['nama', 'telp']))->toBe([])
        ->and($finder->find(['nama', 'total']))->toBe([])
        ->and($finder->find([]))->toBe([])
        ->and($finder->find([null, 123, true, 0.5]))->toBe([]);
});

it('keeps the first column for a repeated key', function (): void {
    expect((new ColumnFinder)->find(['hp', 'telp', 'total', 'belanja']))->toBe(['telp' => 0, 'total' => 2]);
});

it('normalizes header text like the legacy script', function (): void {
    expect((new ColumnFinder)->find(["\u{a0}Telp\t", "Total \n Belanja"]))->toBe(['telp' => 0, 'total' => 1])
        ->and((new ColumnFinder)->find(['_telp', 'total']))->toBe([]);
});
