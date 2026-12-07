<?php

declare(strict_types=1);

use App\Domain\Rekap\Reading\WorkbookParser;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use Tests\Support\Golden;
use Tests\Support\XlsxBuilder;

it('matches the legacy script', function (string $case): void {
    $expected = Golden::expected($case);
    $path = XlsxBuilder::write(Golden::sheets($case));

    try {
        $items = iterator_to_array((new WorkbookParser(new OpenSpoutSource))->rows($path), false);
    } finally {
        gc_collect_cycles();
        expect(unlink($path))->toBeTrue();
    }

    $deviating = Golden::deviatingTelp($case);

    expect(Golden::ranking($items, $deviating))->toBe($expected['ranking'])
        ->and(Golden::log($items, $deviating))->toBe($expected['log']);
})->with(Golden::cases());
