<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use DateTimeImmutable;
use DateTimeZone;
use UnexpectedValueException;

final class Column
{
    private const string UTC = 'UTC';

    public static function int(object $row, string $name): int
    {
        $value = $row->{$name} ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1) {
            return (int) $value;
        }

        throw new UnexpectedValueException("Kolom {$name} bukan bilangan bulat.");
    }

    public static function string(object $row, string $name): string
    {
        $value = $row->{$name} ?? null;
        if (is_string($value)) {
            return $value;
        }

        throw new UnexpectedValueException("Kolom {$name} bukan teks.");
    }

    public static function dateTime(object $row, string $name): DateTimeImmutable
    {
        return new DateTimeImmutable(self::string($row, $name), new DateTimeZone(self::UTC));
    }
}
