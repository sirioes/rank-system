<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

use App\Domain\Rekap\Parsing\ColumnFinder;
use App\Domain\Rekap\Reading\SheetParser;

final class HeaderTidakDitemukanException extends ApplicationException
{
    public function __construct()
    {
        parent::__construct(sprintf(
            'Kolom telp dan total tidak ditemukan di %d baris pertama sheet mana pun. Nama kolom telp yang diterima: %s. Nama kolom total yang diterima: %s.',
            SheetParser::HEADER_SCAN,
            implode(', ', ColumnFinder::ALIASES[ColumnFinder::TELP]),
            implode(', ', ColumnFinder::ALIASES[ColumnFinder::TOTAL]),
        ));
    }
}
