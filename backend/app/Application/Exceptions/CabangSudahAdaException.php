<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class CabangSudahAdaException extends ApplicationException
{
    public function __construct(string $nama)
    {
        parent::__construct("Cabang '{$nama}' sudah ada.");
    }
}
