<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

final class ThousandsFixer
{
    public function fix(DecimalNumber $number): DecimalNumber
    {
        return $number->isPositiveBelowThousand() ? $number->timesThousand() : $number;
    }
}
