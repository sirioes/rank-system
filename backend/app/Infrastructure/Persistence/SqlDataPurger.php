<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Admin\DataPurger;
use App\Application\Admin\HasilBersihkan;
use Illuminate\Support\Facades\DB;

final class SqlDataPurger implements DataPurger
{
    public function purgeAll(): HasilBersihkan
    {
        return DB::transaction(static function (): HasilBersihkan {
            DB::table('catatan')->delete();
            $baris = DB::table('transaksi')->delete();
            $cabang = DB::table('cabang')->delete();

            return new HasilBersihkan($cabang, $baris);
        });
    }
}
