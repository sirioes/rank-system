<?php

declare(strict_types=1);

namespace App\Application\Admin;

use App\Application\Exceptions\KonfirmasiSalahException;

final class BersihkanData
{
    public const string KONFIRMASI = 'HAPUS SEMUA';

    public function __construct(private readonly DataPurger $purger) {}

    public function handle(?string $konfirmasi): HasilBersihkan
    {
        if ($konfirmasi !== self::KONFIRMASI) {
            throw new KonfirmasiSalahException(self::KONFIRMASI);
        }

        return $this->purger->purgeAll();
    }
}
