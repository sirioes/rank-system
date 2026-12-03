<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final class SheetNames
{
    private const string FORBIDDEN = '/[\[\]:*?\/\\\\\']/u';

    private const string REPLACEMENT = '_';

    private const int MAX_LENGTH = 31;

    private const int FIRST_SUFFIX = 2;

    private const array RESERVED = ['history'];

    /**
     * @var array<string, true>
     */
    private array $used = [];

    public function __construct()
    {
        foreach (self::RESERVED as $reserved) {
            $this->used[$reserved] = true;
        }
    }

    public function allocate(string $name): string
    {
        $base = mb_substr((string) preg_replace(self::FORBIDDEN, self::REPLACEMENT, $name), 0, self::MAX_LENGTH);
        $title = $base;
        $suffix = self::FIRST_SUFFIX;
        while (isset($this->used[mb_strtolower($title)])) {
            $ending = sprintf(' (%d)', $suffix);
            $title = mb_substr($base, 0, self::MAX_LENGTH - mb_strlen($ending)).$ending;
            $suffix++;
        }
        $this->used[mb_strtolower($title)] = true;

        return $title;
    }
}
