<?php

declare(strict_types=1);

use App\Domain\Rekap\Reading\ParsedRow;
use App\Domain\Rekap\Reading\WorkbookParser;
use Tests\Support\InMemorySpreadsheetSource;

it('parses every sheet of the source in order', function (): void {
    $source = new InMemorySpreadsheetSource([
        [['telp', 'total'], ['081200000001', 5000]],
        [['judul saja']],
        [['nama', 'hp', 'belanja'], ['Guide', '081200000002', 7000]],
    ]);

    $items = iterator_to_array((new WorkbookParser($source))->rows('contoh.xlsx'), false);

    expect($items)->toEqual([
        new ParsedRow(2, '081200000001', '', 50000000),
        new ParsedRow(2, '081200000002', 'Guide', 70000000),
    ])->and($source->openedPaths)->toBe(['contoh.xlsx']);
});
