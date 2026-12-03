<?php

declare(strict_types=1);

use App\Domain\Rekap\Export\SheetNames;

it('replaces characters excel forbids in sheet names', function (): void {
    expect((new SheetNames)->allocate("Cabang [A]:*?/\\'"))->toBe('Cabang _A_______');
});

it('limits names to 31 characters', function (): void {
    expect((new SheetNames)->allocate(str_repeat('a', 40)))->toBe(str_repeat('a', 31));
});

it('makes names unique regardless of case like the legacy script', function (): void {
    $names = new SheetNames;

    expect($names->allocate('Gabungan'))->toBe('Gabungan')
        ->and($names->allocate('gabungan'))->toBe('gabungan (2)')
        ->and($names->allocate('GABUNGAN'))->toBe('GABUNGAN (3)')
        ->and($names->allocate(str_repeat('b', 35)))->toBe(str_repeat('b', 31))
        ->and($names->allocate(str_repeat('B', 33)))->toBe(str_repeat('B', 27).' (2)');
});

it('never uses the name excel reserves', function (): void {
    expect((new SheetNames)->allocate('History'))->toBe('History (2)');
});

it('keeps suffixed names within 31 characters past the tenth duplicate', function (): void {
    $names = new SheetNames;
    $allocated = [];
    for ($index = 0; $index < 12; $index++) {
        $allocated[] = $names->allocate(str_repeat('c', 40));
    }

    expect(max(array_map(mb_strlen(...), $allocated)))->toBe(31)
        ->and($allocated[10])->toBe(str_repeat('c', 26).' (11)')
        ->and(count(array_unique(array_map(mb_strtolower(...), $allocated))))->toBe(12);
});
