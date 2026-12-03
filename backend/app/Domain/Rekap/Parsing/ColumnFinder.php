<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

final class ColumnFinder
{
    public const string TELP = 'telp';

    public const string NAMA = 'nama';

    public const string TOTAL = 'total';

    private const array ALIASES = [
        self::TELP => ['telp', 'telepon', 'no telp', 'no telepon', 'no hp', 'nomor hp', 'hp', 'phone'],
        self::NAMA => ['nama', 'nama guide', 'name', 'nama g'],
        self::TOTAL => ['total belanja', 'total', 'belanja'],
    ];

    private const array REQUIRED = [self::TELP, self::TOTAL];

    /**
     * @param  array<int, string|int|float|bool|null>  $cells
     * @return array<string, int>
     */
    public function find(array $cells): array
    {
        $found = [];
        foreach ($cells as $index => $cell) {
            $name = $this->headerName($cell);
            foreach (self::ALIASES as $key => $aliases) {
                if (! isset($found[$key]) && in_array($name, $aliases, true)) {
                    $found[$key] = $index;
                }
            }
        }

        foreach (self::REQUIRED as $key) {
            if (! isset($found[$key])) {
                return [];
            }
        }

        return $found;
    }

    private function headerName(string|int|float|bool|null $cell): string
    {
        $text = PythonText::isTruthy($cell) ? PythonText::str($cell) : '';

        return PythonText::collapseWhitespace(str_replace('_', ' ', mb_strtolower(PythonText::strip($text))));
    }
}
