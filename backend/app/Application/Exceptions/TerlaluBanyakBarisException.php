<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class TerlaluBanyakBarisException extends ApplicationException
{
    public function __construct(int $maxRows)
    {
        parent::__construct(sprintf('File berisi lebih dari %s baris data.', number_format($maxRows, 0, ',', '.')));
    }
}
