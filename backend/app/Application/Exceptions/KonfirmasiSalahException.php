<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class KonfirmasiSalahException extends ApplicationException
{
    public function __construct(string $expected)
    {
        parent::__construct("Ketik {$expected} persis untuk menghapus seluruh data.");
    }
}
