<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyFactoryInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\FileBasedStrategy;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\InMemoryStrategy;

final class SharedStringsCaching implements CachingStrategyFactoryInterface
{
    public const int BYTES_PER_STRING = 256;

    private const int STRINGS_PER_TEMP_FILE = 10000;

    private const int UNLIMITED = -1;

    public function createBestCachingStrategy(?int $sharedStringsUniqueCount, string $tempFolder): CachingStrategyInterface
    {
        if ($sharedStringsUniqueCount !== null && $this->fitsInMemory($sharedStringsUniqueCount)) {
            return new InMemoryStrategy;
        }

        return new FileBasedStrategy($tempFolder, self::STRINGS_PER_TEMP_FILE);
    }

    private function fitsInMemory(int $uniqueCount): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit === self::UNLIMITED) {
            return true;
        }

        return $uniqueCount <= intdiv(max(0, $limit - memory_get_usage()), self::BYTES_PER_STRING);
    }
}
