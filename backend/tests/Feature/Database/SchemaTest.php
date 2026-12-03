<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Cabang;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function cabangContoh(string $nama): Cabang
{
    return Cabang::query()->create([
        'nama' => $nama,
        'filename' => 'contoh.xlsx',
        'sha256' => str_repeat('0', 64),
        'uploaded_at' => new DateTimeImmutable('2026-12-03 00:00:00'),
        'rows_ok' => 1,
        'rows_skipped' => 1,
    ]);
}

it('keeps cabang names unique regardless of letter case', function (): void {
    cabangContoh('Cabang Contoh');

    expect(fn () => cabangContoh('cabang CONTOH'))->toThrow(QueryException::class);
});

it('deletes transaksi and catatan together with their cabang', function (): void {
    $cabang = cabangContoh('Cabang Contoh');
    $cabang->transaksi()->create(['row_no' => 2, 'telp' => '081200000001', 'nama' => 'Contoh', 'total_scaled' => 50000000]);
    $cabang->catatan()->create(['row_no' => 3, 'keterangan' => 'telp tidak valid, dilewati', 'isi_asli' => "telp='x'"]);

    $cabang->delete();

    expect(DB::table('transaksi')->count())->toBe(0)
        ->and(DB::table('catatan')->count())->toBe(0);
});

it('stores telp as text so leading zeros survive', function (): void {
    cabangContoh('Cabang Contoh')->transaksi()->create([
        'row_no' => 2, 'telp' => '081200000001', 'nama' => '', 'total_scaled' => 1,
    ]);

    expect(DB::table('transaksi')->value('telp'))->toBe('081200000001');
});

it('runs on a sqlite version with window functions', function (): void {
    $version = DB::scalar('select sqlite_version()');
    $ranks = DB::select(
        'select rank() over (order by total desc) as rank from (select 300 as total union all select 300 union all select 100)',
    );

    expect(is_string($version) && version_compare($version, '3.25.0', '>='))->toBeTrue()
        ->and($ranks)->toEqual([(object) ['rank' => 1], (object) ['rank' => 1], (object) ['rank' => 3]]);
});
