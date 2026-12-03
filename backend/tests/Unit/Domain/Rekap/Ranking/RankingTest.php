<?php

declare(strict_types=1);

use App\Domain\Rekap\Ranking\CompetitionRanker;
use App\Domain\Rekap\Ranking\Nominal;

it('assigns competition ranks', function (): void {
    $ranker = new CompetitionRanker;

    expect($ranker->ranks([500, 300, 300, 100]))->toBe([1, 2, 2, 4])
        ->and($ranker->ranks([300, 300, 300]))->toBe([1, 1, 1])
        ->and($ranker->ranks([900, 800, 800, 800, 100, 100]))->toBe([1, 2, 2, 2, 5, 5])
        ->and($ranker->ranks([100]))->toBe([1])
        ->and($ranker->ranks([]))->toBe([]);
});

it('converts scaled totals to a json number', function (int $scaled, int|float $expected): void {
    expect(Nominal::fromScaled($scaled))->toBe($expected);
})->with([
    [12500000000, 1250000],
    [12507500, 1250.75],
    [10000050, 1000.005],
    [-15000, -1.5],
    [0, 0],
]);
