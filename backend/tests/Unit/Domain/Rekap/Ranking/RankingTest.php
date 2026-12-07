<?php

declare(strict_types=1);

use App\Domain\Rekap\Ranking\Nominal;

it('converts scaled totals to a json number', function (int $scaled, int|float $expected): void {
    expect(Nominal::fromScaled($scaled))->toBe($expected);
})->with([
    [12500000000, 1250000],
    [12507500, 1250.75],
    [10000050, 1000.005],
    [-15000, -1.5],
    [0, 0],
]);
