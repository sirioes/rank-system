<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class BelumAdaCabangException extends ApplicationException
{
    public function __construct()
    {
        parent::__construct('Belum ada cabang yang dapat digabung.');
    }
}
