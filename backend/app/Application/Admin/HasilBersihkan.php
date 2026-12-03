<?php

declare(strict_types=1);

namespace App\Application\Admin;

final readonly class HasilBersihkan
{
    public function __construct(
        public int $cabangDihapus,
        public int $barisDihapus,
    ) {}
}
