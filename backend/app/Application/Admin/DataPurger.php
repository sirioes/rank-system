<?php

declare(strict_types=1);

namespace App\Application\Admin;

interface DataPurger
{
    public function purgeAll(): HasilBersihkan;
}
