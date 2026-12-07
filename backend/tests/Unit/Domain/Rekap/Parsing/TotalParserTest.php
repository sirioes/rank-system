<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\TotalParser;
use App\Domain\Rekap\Parsing\UnrecognizedTotalException;

it('parses totals like the legacy script', function (string|int|float|bool|null $value, string $expected): void {
    expect((string) (new TotalParser)->parse($value))->toBe($expected);
})->with([
    ['Rp 1.250.000', '1250000'],
    ['Rp. 1,250,000', '1250000'],
    ['RP.500', '500.0'],
    ['1.250', '1250'],
    ['1,000', '1000'],
    ['1,5', '1.5'],
    ['12.5', '12.5'],
    ['1250.75', '1250.75'],
    ['750', '750.0'],
    ['-5000', '-5000.0'],
    [' 2 000 000 ', '2000000.0'],
    ["1\u{a0}500", '1500.0'],
    ['1_000', '1000.0'],
    ['1e3', '1000.0'],
    ['.5', '0.5'],
    ['5.', '5.0'],
    ['Rp', '0'],
    ['', '0'],
    [250, '250'],
    [-2000, '-2000'],
    [0.5, '0.5'],
    [1500.25, '1500.25'],
    [null, '0'],
    [true, '0'],
    [false, '0'],
]);

it('rejects unrecognized totals with the legacy message', function (string $value, string $message): void {
    expect(fn () => (new TotalParser)->parse($value))
        ->toThrow(UnrecognizedTotalException::class, $message);
})->with([
    ['abc', "total tidak dikenali: 'abc'"],
    ['--5', "total tidak dikenali: '--5'"],
    ['1.250,-5', "total tidak dikenali: '1.250,-5'"],
    ['Rp -,-,-', "total tidak dikenali: 'Rp -,-,-'"],
    ['1__000', "total tidak dikenali: '1__000'"],
    ['_1000', "total tidak dikenali: '_1000'"],
    ['inf', "total tidak dikenali: 'inf'"],
    ['nan', "total tidak dikenali: 'nan'"],
    ['1e400', "total tidak dikenali: '1e400'"],
    ['1e20', "total terlalu besar: '1e20'"],
    ['1.000.000.000.000.000.000', "total terlalu besar: '1.000.000.000.000.000.000'"],
]);

it('reads common rupiah notations the legacy script skipped', function (string $value, int $scaled): void {
    expect((new TotalParser)->parse($value)->toScaled())->toBe($scaled);
})->with([
    'strip' => ['-', 0],
    'rp strip' => ['Rp -', 0],
    'rp strip rapat' => ['Rp-', 0],
    'strip berspasi' => [' - ', 0],
    'en dash' => ["\u{2013}", 0],
    'em dash' => ["\u{2014}", 0],
    'nol dengan akhiran' => ['Rp 0,-', 0],
    'strip dengan akhiran' => ['Rp -,-', 0],
    'strip dengan akhiran tanpa rp' => ['-,-', 0],
    'akhiran koma strip' => ['165.705.000,-', 1657050000000],
    'akhiran titik strip' => ['165,705,000.-', 1657050000000],
    'rp dengan akhiran' => ['Rp 165.705.000,-', 1657050000000],
    'ribuan titik desimal koma' => ['165.705.000,00', 1657050000000],
    'rp titik dengan desimal' => ['Rp. 165.705.000,00', 1657050000000],
    'ribuan koma desimal titik' => ['165,705,000.00', 1657050000000],
    'desimal campur' => ['1.250,50', 12505000],
    'idr' => ['IDR 165.705.000', 1657050000000],
]);

it('accepts unicode decimal digits like python', function (string $value, string $expected): void {
    expect((string) (new TotalParser)->parse($value))->toBe($expected);
})->with([
    ['１.２５０.０００', '1250000'],
    ['١٢٣٤٥', '12345.0'],
    ['Rp ５００', '500.0'],
    ['𝟏𝟐𝟑𝟒', '1234.0'],
]);

it('rejects totals that cannot be cleaned instead of treating them as zero', function (): void {
    expect(fn () => (new TotalParser)->parse("\xff1000"))->toThrow(UnrecognizedTotalException::class);
});
