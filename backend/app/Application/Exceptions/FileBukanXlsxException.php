<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class FileBukanXlsxException extends ApplicationException
{
    public function __construct()
    {
        parent::__construct('File harus berupa Excel .xlsx yang valid.');
    }
}
