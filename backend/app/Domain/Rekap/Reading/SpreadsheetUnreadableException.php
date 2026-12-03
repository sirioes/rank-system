<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

use RuntimeException;
use Throwable;

final class SpreadsheetUnreadableException extends RuntimeException
{
    public static function because(Throwable $previous): self
    {
        return new self('File spreadsheet tidak dapat dibaca.', 0, $previous);
    }
}
