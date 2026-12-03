<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\DecimalNumber;
use App\Domain\Rekap\Parsing\ThousandsFixer;

it('multiplies only totals between zero and a thousand', function (string $total, string $expected): void {
    expect((string) (new ThousandsFixer)->fix(DecimalNumber::parse($total)))->toBe($expected);
})->with([
    ['0', '0'],
    ['1', '1000'],
    ['999', '999000'],
    ['1000', '1000'],
    ['-5', '-5'],
    ['0.5', '500.0'],
]);

it('returns the same instance when nothing changes', function (): void {
    $total = DecimalNumber::parse('1000');

    expect((new ThousandsFixer)->fix($total))->toBe($total);
});
