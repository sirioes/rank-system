<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\PythonText;

it('formats floats like python repr', function (float $value, string $expected): void {
    expect(PythonText::floatRepr($value))->toBe($expected);
})->with([
    [1500.0, '1500.0'],
    [0.5, '0.5'],
    [-2.5, '-2.5'],
    [81200.5, '81200.5'],
    [0.1 + 0.2, '0.30000000000000004'],
    [1234567890123456.0, '1234567890123456.0'],
    [1e16, '1e+16'],
    [1.2345678901234568e17, '1.2345678901234568e+17'],
    [1e100, '1e+100'],
    [0.0001, '0.0001'],
    [0.00001, '1e-05'],
    [1.5e-7, '1.5e-07'],
    [0.0, '0.0'],
    [-0.0, '-0.0'],
    [INF, 'inf'],
    [-INF, '-inf'],
    [NAN, 'nan'],
]);

it('formats scalars like python repr', function (string|int|float|bool|null $value, string $expected): void {
    expect(PythonText::repr($value))->toBe($expected);
})->with([
    [null, 'None'],
    [true, 'True'],
    [false, 'False'],
    [250, '250'],
    [-5, '-5'],
    [0.5, '0.5'],
    ['abc', "'abc'"],
    ['', "''"],
    ["O'Brien", '"O\'Brien"'],
    ['a"b\'c', '\'a"b\\\'c\''],
    ["Tab\tNama", "'Tab\\tNama'"],
    ["baris\nbaru\r", "'baris\\nbaru\\r'"],
    ['garis\\miring', "'garis\\\\miring'"],
    ["\x00\x1f\x7f", "'\\x00\\x1f\\x7f'"],
    ["a\u{a0}b", "'a\\xa0b'"],
    ["a\u{200b}b", "'a\\u200bb'"],
    ['Élodie 😀', "'Élodie 😀'"],
]);

it('treats only empty strings and zero values as falsy', function (string|int|float|bool|null $value, bool $expected): void {
    expect(PythonText::isTruthy($value))->toBe($expected);
})->with([
    ['0', true],
    ['', false],
    [0, false],
    [0.0, false],
    [-0.0, false],
    [NAN, true],
    [null, false],
    [false, false],
    [1, true],
]);

it('collapses and strips unicode whitespace like python', function (): void {
    expect(PythonText::collapseWhitespace("a \t\u{a0}\u{3000}b\x1cc"))->toBe('a b c')
        ->and(PythonText::strip("\u{a0} a b \n\u{2009}"))->toBe('a b')
        ->and(PythonText::strip('a_'))->toBe('a_');
});

it('converts values to text like python str', function (): void {
    expect(PythonText::str('Guide'))->toBe('Guide')
        ->and(PythonText::str(5.0))->toBe('5.0')
        ->and(PythonText::str(123))->toBe('123')
        ->and(PythonText::str(true))->toBe('True');
});
