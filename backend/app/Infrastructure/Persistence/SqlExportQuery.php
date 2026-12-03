<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Export\CabangEkspor;
use App\Application\Export\ExportQuery;
use App\Domain\Rekap\Export\LogEntry;
use App\Domain\Rekap\Export\RankingEntry;
use Closure;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SqlExportQuery implements ExportQuery
{
    private const int BATCH_SIZE = 1000;

    public function snapshot(Closure $work): mixed
    {
        return DB::transaction($work);
    }

    public function cabang(int $id): ?CabangEkspor
    {
        $row = $this->cabangQuery()->where('c.id', $id)->first();

        return $row === null ? null : $this->cabangEkspor($row);
    }

    public function cabangByUploadOrder(): array
    {
        $items = [];
        foreach ($this->cabangQuery()->orderBy('c.uploaded_at')->orderBy('c.id')->get() as $row) {
            $items[] = $this->cabangEkspor($row);
        }

        return $items;
    }

    /**
     * @return Generator<int, RankingEntry, mixed, void>
     */
    public function ranking(int $cabangId): Generator
    {
        foreach ($this->rankedRows($cabangId) as $row) {
            yield $this->entry($row);
        }
    }

    /**
     * @return Generator<int, RankingEntry, mixed, void>
     */
    public function gabungan(array $cabangIds): Generator
    {
        $batch = [];
        foreach ($this->rankedRows(null) as $row) {
            $batch[] = $row;
            if (count($batch) === self::BATCH_SIZE) {
                yield from $this->withPerCabang($batch, $cabangIds);
                $batch = [];
            }
        }
        yield from $this->withPerCabang($batch, $cabangIds);
    }

    /**
     * @return Generator<int, LogEntry, mixed, void>
     */
    public function catatan(?int $cabangId): Generator
    {
        $rows = DB::table('catatan as k')
            ->join('cabang as c', 'c.id', '=', 'k.cabang_id')
            ->select(['c.nama', 'k.row_no', 'k.keterangan', 'k.isi_asli'])
            ->when($cabangId !== null, fn (Builder $query) => $query->where('k.cabang_id', $cabangId))
            ->orderBy('c.uploaded_at')
            ->orderBy('c.id')
            ->orderBy('k.id')
            ->cursor();

        foreach ($rows as $row) {
            yield new LogEntry(
                Column::string($row, 'nama'),
                Column::int($row, 'row_no'),
                Column::string($row, 'keterangan'),
                Column::string($row, 'isi_asli'),
            );
        }
    }

    private function cabangQuery(): Builder
    {
        return DB::table('cabang as c')
            ->select(['c.id', 'c.nama'])
            ->selectSub(
                DB::table('transaksi')->selectRaw('COALESCE(SUM(total_scaled), 0)')->whereColumn('transaksi.cabang_id', 'c.id'),
                'total_scaled',
            )
            ->selectSub(
                DB::table('catatan')->selectRaw('COUNT(*)')->whereColumn('catatan.cabang_id', 'c.id'),
                'catatan',
            );
    }

    private function cabangEkspor(object $row): CabangEkspor
    {
        return new CabangEkspor(
            Column::int($row, 'id'),
            Column::string($row, 'nama'),
            Column::int($row, 'total_scaled'),
            Column::int($row, 'catatan'),
        );
    }

    /**
     * @return iterable<object>
     */
    private function rankedRows(?int $cabangId): iterable
    {
        return DB::query()
            ->fromSub(RankingSql::ranked($cabangId), 'ranked')
            ->orderByDesc('total_scaled')
            ->orderBy('first_id')
            ->cursor();
    }

    /**
     * @param  list<object>  $rows
     * @param  list<int>  $cabangIds
     * @return Generator<int, RankingEntry, mixed, void>
     */
    private function withPerCabang(array $rows, array $cabangIds): Generator
    {
        if ($rows === []) {
            return;
        }

        $totals = [];
        $perCabang = DB::table('transaksi')
            ->selectRaw('telp, cabang_id, SUM(total_scaled) AS total_scaled')
            ->whereIn('telp', array_map(static fn (object $row): string => Column::string($row, 'telp'), $rows))
            ->groupBy('telp', 'cabang_id')
            ->get();
        foreach ($perCabang as $total) {
            $totals[Column::string($total, 'telp')][Column::int($total, 'cabang_id')] = Column::int($total, 'total_scaled');
        }

        foreach ($rows as $row) {
            $telp = Column::string($row, 'telp');
            yield $this->entry($row, array_map(
                static fn (int $cabangId): ?int => $totals[$telp][$cabangId] ?? null,
                $cabangIds,
            ));
        }
    }

    /**
     * @param  list<int|null>  $perCabang
     */
    private function entry(object $row, array $perCabang = []): RankingEntry
    {
        return new RankingEntry(
            Column::int($row, 'peringkat'),
            Column::string($row, 'telp'),
            is_string($row->nama ?? null) ? $row->nama : '',
            Column::int($row, 'total_scaled'),
            $perCabang,
        );
    }
}
