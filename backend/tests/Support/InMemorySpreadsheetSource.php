<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Rekap\Reading\SpreadsheetSource;

final class InMemorySpreadsheetSource implements SpreadsheetSource
{
    /**
     * @var list<string>
     */
    public array $openedPaths = [];

    /**
     * @param  list<list<list<string|int|float|bool|null>>>  $sheets
     */
    public function __construct(private readonly array $sheets) {}

    /**
     * @return list<array<int, list<string|int|float|bool|null>>>
     */
    public function sheets(string $path): array
    {
        $this->openedPaths[] = $path;

        return array_map(self::numbered(...), $this->sheets);
    }

    /**
     * @param  list<list<string|int|float|bool|null>>  $rows
     * @return array<int, list<string|int|float|bool|null>>
     */
    public static function numbered(array $rows): array
    {
        $numbered = [];
        foreach ($rows as $index => $cells) {
            $numbered[$index + 1] = $cells;
        }

        return $numbered;
    }
}
