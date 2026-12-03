<?php

declare(strict_types=1);

use App\Domain\Rekap\Parsing\PhoneNormalizer;

it('normalizes phone numbers like the legacy script', function (string|int|float|bool|null $value, ?string $expected): void {
    expect((new PhoneNormalizer)->normalize($value))->toBe($expected);
})->with([
    ['+62 812-0000-0001', '081200000001'],
    ['6281200000001', '081200000001'],
    ['812 0000 0001', '081200000001'],
    ['081200000001', '081200000001'],
    [' 0812.0000.0001 ', '081200000001'],
    ['0062812000000', '0062812000000'],
    [81200000001, '081200000001'],
    [81200000001.0, '081200000001'],
    ['081200000', '081200000'],
    ['08120000', null],
    ['tidak ada', null],
    ['', null],
    [81200.5, null],
    [NAN, null],
    [INF, null],
    [true, null],
    [null, null],
    ['٠٨١٢٠٠٠٠٠٠٠١', '٠٨١٢٠٠٠٠٠٠٠١'],
]);
