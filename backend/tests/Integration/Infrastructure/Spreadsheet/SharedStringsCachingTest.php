<?php

declare(strict_types=1);

use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use App\Infrastructure\Spreadsheet\SharedStringsCaching;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyFactoryInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\FileBasedStrategy;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\InMemoryStrategy;
use Tests\Support\XlsxBuilder;

const FREE_MEMORY_BYTES = 64 * 1048576;

function withMemoryLimit(string $limit, Closure $check): void
{
    $previous = (string) ini_get('memory_limit');
    expect(ini_set('memory_limit', $limit))->not->toBeFalse();

    try {
        $check();
    } finally {
        ini_set('memory_limit', $previous);
    }
}

/**
 * @return list<list<string|int|float|bool|null>>
 */
function readRows(string $path, CachingStrategyFactoryInterface $caching): array
{
    $read = [];
    foreach ((new OpenSpoutSource($caching))->sheets($path) as $rows) {
        foreach ($rows as $cells) {
            $read[] = $cells;
        }
    }

    return $read;
}

it('keeps shared strings in memory when they fit the memory limit', function (): void {
    withMemoryLimit((string) (memory_get_usage() + FREE_MEMORY_BYTES), function (): void {
        expect((new SharedStringsCaching)->createBestCachingStrategy(200000, sys_get_temp_dir()))
            ->toBeInstanceOf(InMemoryStrategy::class);
    });
});

it('falls back to temp files when shared strings exceed the memory limit', function (): void {
    withMemoryLimit((string) (memory_get_usage() + FREE_MEMORY_BYTES), function (): void {
        $tooMany = intdiv(FREE_MEMORY_BYTES, SharedStringsCaching::BYTES_PER_STRING) + 1;

        expect((new SharedStringsCaching)->createBestCachingStrategy($tooMany, sys_get_temp_dir()))
            ->toBeInstanceOf(FileBasedStrategy::class);
    });
});

it('falls back to temp files when the shared strings count is unknown', function (): void {
    expect((new SharedStringsCaching)->createBestCachingStrategy(null, sys_get_temp_dir()))
        ->toBeInstanceOf(FileBasedStrategy::class);
});

it('keeps shared strings in memory without a memory limit', function (): void {
    withMemoryLimit('-1', function (): void {
        expect((new SharedStringsCaching)->createBestCachingStrategy(5000000, sys_get_temp_dir()))
            ->toBeInstanceOf(InMemoryStrategy::class);
    });
});

it('reads shared strings the same way from memory and from temp files', function (): void {
    $rows = [['nama', 'telp', 'total belanja']];
    for ($guide = 1; $guide <= 25; $guide++) {
        $rows[] = ["Guide Contoh {$guide}", sprintf('0812%08d', $guide), $guide * 1000];
    }
    $path = XlsxBuilder::write([['name' => 'Data', 'rows' => $rows]], sharedStrings: true);
    $tempFiles = new class implements CachingStrategyFactoryInterface
    {
        public function createBestCachingStrategy(?int $sharedStringsUniqueCount, string $tempFolder): CachingStrategyInterface
        {
            return new FileBasedStrategy($tempFolder, 4);
        }
    };

    try {
        expect(readRows($path, new SharedStringsCaching))->toBe($rows)
            ->and(readRows($path, $tempFiles))->toBe($rows);
    } finally {
        gc_collect_cycles();
        expect(unlink($path))->toBeTrue();
    }
});
