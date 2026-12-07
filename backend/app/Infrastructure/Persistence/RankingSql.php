<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class RankingSql
{
    public static function ranked(?int $cabangId): Builder
    {
        $aggregated = DB::table('transaksi')
            ->selectRaw('telp, SUM(total_scaled) AS total_scaled, MIN(id) AS first_id')
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId))
            ->groupBy('telp');

        $firstNamaId = DB::table('transaksi')
            ->selectRaw('telp, MIN(id) AS nama_id')
            ->where('nama', '<>', '')
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId))
            ->groupBy('telp');

        return DB::query()
            ->fromSub($aggregated, 'agg')
            ->leftJoinSub($firstNamaId, 'first_nama', 'first_nama.telp', '=', 'agg.telp')
            ->leftJoin('transaksi as named', 'named.id', '=', 'first_nama.nama_id')
            ->select(['agg.telp', 'agg.total_scaled', 'agg.first_id', 'named.nama']);
    }

    public static function numbered(?int $cabangId): Builder
    {
        return DB::query()
            ->fromSub(self::ranked($cabangId), 'ranked')
            ->select('*')
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY total_scaled DESC, first_id) AS nomor');
    }
}
