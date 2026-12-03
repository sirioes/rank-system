<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Cabang\CabangRepository;
use App\Application\Exceptions\CabangSudahAdaException;
use App\Domain\Rekap\Reading\LogItem;
use App\Domain\Rekap\Reading\ParsedRow;
use App\Infrastructure\Persistence\Eloquent\Cabang;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

final class EloquentCabangRepository implements CabangRepository
{
    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function idByNama(string $nama): ?int
    {
        $wanted = mb_strtolower($nama);
        foreach (DB::table('cabang')->select(['id', 'nama'])->get() as $row) {
            if (mb_strtolower(Column::string($row, 'nama')) === $wanted) {
                return Column::int($row, 'id');
            }
        }

        return null;
    }

    public function namaBySha256(string $sha256, ?int $exceptId): ?string
    {
        $nama = DB::table('cabang')
            ->where('sha256', $sha256)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->orderBy('id')
            ->value('nama');

        return is_string($nama) ? $nama : null;
    }

    public function create(string $nama, string $filename, string $sha256): int
    {
        try {
            return $this->insert($nama, $filename, $sha256);
        } catch (UniqueConstraintViolationException) {
            throw new CabangSudahAdaException($nama);
        }
    }

    private function insert(string $nama, string $filename, string $sha256): int
    {
        return Cabang::query()->create([
            'nama' => $nama,
            'filename' => $filename,
            'sha256' => $sha256,
            'uploaded_at' => Date::now('UTC'),
            'rows_ok' => 0,
            'rows_skipped' => 0,
        ])->id;
    }

    public function delete(int $id): bool
    {
        return Cabang::query()->whereKey($id)->delete() > 0;
    }

    public function addTransaksi(int $cabangId, array $rows): void
    {
        DB::table('transaksi')->insert(array_map(static fn (ParsedRow $row): array => [
            'cabang_id' => $cabangId,
            'row_no' => $row->rowNo,
            'telp' => $row->telp,
            'nama' => $row->nama,
            'total_scaled' => $row->totalScaled,
        ], $rows));
    }

    public function addCatatan(int $cabangId, array $items): void
    {
        DB::table('catatan')->insert(array_map(static fn (LogItem $item): array => [
            'cabang_id' => $cabangId,
            'row_no' => $item->rowNo,
            'keterangan' => $item->keterangan,
            'isi_asli' => $item->isiAsli,
        ], $items));
    }

    public function updateCounts(int $cabangId, int $rowsOk, int $rowsSkipped): void
    {
        Cabang::query()->whereKey($cabangId)->update(['rows_ok' => $rowsOk, 'rows_skipped' => $rowsSkipped]);
    }
}
