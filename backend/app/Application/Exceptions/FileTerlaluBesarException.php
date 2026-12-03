<?php

declare(strict_types=1);

namespace App\Application\Exceptions;

final class FileTerlaluBesarException extends ApplicationException
{
    public static function upload(int $maxMegabytes): self
    {
        return new self("Ukuran file maksimal {$maxMegabytes} MB.");
    }

    public static function uncompressed(int $maxMegabytes): self
    {
        return new self("Isi file melebihi {$maxMegabytes} MB setelah diekstrak.");
    }
}
