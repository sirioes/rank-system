<?php

declare(strict_types=1);

namespace App\Application\Cabang;

final readonly class UnggahCabangCommand
{
    public function __construct(
        public string $path,
        public string $filename,
        public ?string $nama,
        public bool $timpa,
    ) {}
}
