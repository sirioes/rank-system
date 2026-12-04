<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

final readonly class GuideTeratas
{
    public function __construct(
        public string $telp,
        public string $nama,
    ) {}
}
