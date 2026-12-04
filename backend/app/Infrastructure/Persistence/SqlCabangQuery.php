<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Cabang\Query\CabangQuery;
use App\Application\Cabang\Query\CatatanBaris;
use App\Application\Cabang\Query\DetailCabang;
use App\Application\Cabang\Query\GuideTeratas;
use App\Application\Cabang\Query\Halaman;
use App\Application\Cabang\Query\RingkasanCabang;
use App\Application\Cabang\Query\RingkasanDashboard;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SqlCabangQuery implements CabangQuery
{
    public function daftar(): array
    {
        $rows = $this->ringkasanQuery()
            ->orderByDesc('c.uploaded_at')
            ->orderByDesc('c.id')
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->ringkasan($row);
        }

        return $items;
    }

    public function detail(int $id): ?DetailCabang
    {
        $row = $this->ringkasanQuery()
            ->addSelect(['c.rows_ok', 'c.rows_skipped'])
            ->where('c.id', $id)
            ->first();

        if ($row === null) {
            return null;
        }

        $teratas = $this->teratas($id);

        return new DetailCabang(
            $this->ringkasan($row),
            $teratas === null ? 0 : Column::int($teratas, 'total_scaled'),
            $teratas === null ? null : $this->guideTeratas($id, Column::string($teratas, 'telp')),
            Column::int($row, 'rows_ok'),
            Column::int($row, 'rows_skipped'),
        );
    }

    public function exists(int $id): bool
    {
        return DB::table('cabang')->where('id', $id)->exists();
    }

    public function catatan(int $id, int $page, int $pageSize): Halaman
    {
        $query = DB::table('catatan')->where('cabang_id', $id);
        $totalItems = (clone $query)->count();

        $rows = $query
            ->select(['row_no', 'keterangan', 'isi_asli'])
            ->orderBy('id')
            ->limit($pageSize)
            ->offset(($page - 1) * $pageSize)
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $items[] = new CatatanBaris(
                Column::int($row, 'row_no'),
                Column::string($row, 'keterangan'),
                Column::string($row, 'isi_asli'),
            );
        }

        return new Halaman($items, $page, $pageSize, $totalItems);
    }

    public function ringkasanDashboard(): RingkasanDashboard
    {
        $totals = DB::table('transaksi')
            ->selectRaw('COUNT(DISTINCT telp) AS guide_unik, COALESCE(SUM(total_scaled), 0) AS total_scaled')
            ->first();

        return new RingkasanDashboard(
            DB::table('cabang')->count(),
            $totals === null ? 0 : Column::int($totals, 'guide_unik'),
            $totals === null ? 0 : Column::int($totals, 'total_scaled'),
            DB::table('catatan')->count(),
        );
    }

    private function ringkasanQuery(): Builder
    {
        return DB::table('cabang as c')
            ->select(['c.id', 'c.nama', 'c.filename', 'c.uploaded_at'])
            ->selectSub(
                DB::table('transaksi')->selectRaw('COUNT(DISTINCT telp)')->whereColumn('transaksi.cabang_id', 'c.id'),
                'guide',
            )
            ->selectSub(
                DB::table('transaksi')->selectRaw('COALESCE(SUM(total_scaled), 0)')->whereColumn('transaksi.cabang_id', 'c.id'),
                'total_scaled',
            )
            ->selectSub(
                DB::table('catatan')->selectRaw('COUNT(*)')->whereColumn('catatan.cabang_id', 'c.id'),
                'catatan',
            );
    }

    private function ringkasan(object $row): RingkasanCabang
    {
        return new RingkasanCabang(
            Column::int($row, 'id'),
            Column::string($row, 'nama'),
            Column::string($row, 'filename'),
            Column::dateTime($row, 'uploaded_at'),
            Column::int($row, 'guide'),
            Column::int($row, 'total_scaled'),
            Column::int($row, 'catatan'),
        );
    }

    private function teratas(int $cabangId): ?object
    {
        return DB::table('transaksi')
            ->selectRaw('telp, SUM(total_scaled) AS total_scaled')
            ->where('cabang_id', $cabangId)
            ->groupBy('telp')
            ->orderByDesc('total_scaled')
            ->orderByRaw('MIN(id)')
            ->first();
    }

    private function guideTeratas(int $cabangId, string $telp): GuideTeratas
    {
        $nama = DB::table('transaksi')
            ->where('cabang_id', $cabangId)
            ->where('telp', $telp)
            ->where('nama', '<>', '')
            ->orderBy('id')
            ->value('nama');

        return new GuideTeratas($telp, is_string($nama) ? $nama : '');
    }
}
