<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Export;

final readonly class TextCell implements ExportCell
{
    public function __construct(public string $text) {}
}
