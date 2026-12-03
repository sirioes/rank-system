<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class TidakAdaBarisValidException extends ApplicationException
{
    public function __construct()
    {
        parent::__construct('Tidak ada baris dengan telp dan total belanja yang valid.');
    }
}
