<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class NamaCabangTidakValidException extends ApplicationException
{
    public function __construct(int $maxLength)
    {
        parent::__construct("Nama cabang wajib diisi dan maksimal {$maxLength} karakter.");
    }
}
