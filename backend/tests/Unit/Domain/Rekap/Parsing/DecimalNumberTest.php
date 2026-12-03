<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\DecimalNumber;

it('prints like python decimal', function (string $literal, string $expected): void {
    expect((string) DecimalNumber::parse($literal))->toBe($expected);
})->with([
    ['250', '250'],
    ['00250', '250'],
    ['1500.0', '1500.0'],
    ['0.0001', '0.0001'],
    ['0.00000001', '1E-8'],
    ['1e+16', '1E+16'],
    ['1.5e-07', '1.5E-7'],
    ['-0', '-0'],
    ['0.00', '0.00'],
    ['-2500.75', '-2500.75'],
]);

it('rejects text that is not a decimal literal', function (string $literal): void {
    expect(fn () => DecimalNumber::parse($literal))->toThrow(InvalidArgumentException::class);
})->with(['', '.', 'abc', '1.2.3', '1e', 'inf']);

it('multiplies by a thousand keeping python exponents', function (string $literal, string $expected): void {
    expect((string) DecimalNumber::parse($literal)->timesThousand())->toBe($expected);
})->with([
    ['250', '250000'],
    ['1.5', '1500.0'],
    ['0.0001', '0.1000'],
    ['750.0', '750000.0'],
]);

it('detects values between zero and a thousand exclusive', function (string $literal, bool $expected): void {
    expect(DecimalNumber::parse($literal)->isPositiveBelowThousand())->toBe($expected);
})->with([
    ['0', false],
    ['0.000', false],
    ['-5', false],
    ['0.0001', true],
    ['999', true],
    ['999.99', true],
    ['1000', false],
    ['1000.0', false],
    ['1e3', false],
]);

it('converts to ten-thousandths of a rupiah rounding half up', function (string $literal, int $expected): void {
    expect(DecimalNumber::parse($literal)->toScaled())->toBe($expected);
})->with([
    ['1250000', 12500000000],
    ['1250.75', 12507500],
    ['1000.005', 10000050],
    ['2000.004', 20000040],
    ['1234.5678', 12345678],
    ['0.00005', 1],
    ['0.00004', 0],
    ['0.0001', 1],
    ['-1.00005', -10001],
    ['1e3', 10000000],
    ['0.1000', 1000],
    ['99999999999999.9999', 999999999999999999],
]);

it('refuses values beyond the integer range', function (string $literal): void {
    expect(fn () => DecimalNumber::parse($literal)->toScaled())->toThrow(OverflowException::class);
})->with(['1e20', '100000000000000']);
