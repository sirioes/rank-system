<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

use InvalidArgumentException;

final class UnrecognizedTotalException extends InvalidArgumentException
{
    public static function for(string|int|float|bool|null $value): self
    {
        return new self('total tidak dikenali: '.PythonText::repr($value));
    }

    public static function tooLarge(string|int|float|bool|null $value): self
    {
        return new self('total terlalu besar: '.PythonText::repr($value));
    }
}
