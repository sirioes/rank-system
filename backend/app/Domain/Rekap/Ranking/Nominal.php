<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Ranking;

final class Nominal
{
    private const int UNITS_PER_RUPIAH = 10000;

    public static function fromScaled(int $scaled): int|float
    {
        return $scaled % self::UNITS_PER_RUPIAH === 0 ? intdiv($scaled, self::UNITS_PER_RUPIAH) : $scaled / self::UNITS_PER_RUPIAH;
    }
}
