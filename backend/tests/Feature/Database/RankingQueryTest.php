<?php

declare(strict_types=1);

use App\Application\Cabang\Query\PeringkatGuide;
use App\Application\Cabang\Query\RankingQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * @param  list<array{string, string, int}>  $rows
 */
function cabangDenganBaris(string $nama, array $rows): int
{
    $id = DB::table('cabang')->insertGetId([
        'nama' => $nama, 'filename' => 'contoh.xlsx', 'sha256' => $nama,
        'uploaded_at' => '2026-12-03 00:00:00', 'rows_ok' => count($rows), 'rows_skipped' => 0,
    ]);
    foreach ($rows as $index => [$telp, $guide, $total]) {
        DB::table('transaksi')->insert([
            'cabang_id' => $id, 'row_no' => $index + 2, 'telp' => $telp, 'nama' => $guide, 'total_scaled' => $total,
        ]);
    }

    return $id;
}

it('sums every cabang and numbers again when no cabang is given', function (): void {
    $a = cabangDenganBaris('Cabang A', [['081200000001', '', 300], ['081200000002', 'Dua A', 500]]);
    cabangDenganBaris('Cabang B', [['081200000001', 'Satu B', 300], ['081200000003', 'Tiga', 600]]);

    $gabungan = app(RankingQuery::class)->ranking(null, null, 1, 50);
    $cabangA = app(RankingQuery::class)->ranking($a, null, 1, 50);

    expect($gabungan->items)->toEqual([
        new PeringkatGuide(1, '081200000001', 'Satu B', 600),
        new PeringkatGuide(2, '081200000003', 'Tiga', 600),
        new PeringkatGuide(3, '081200000002', 'Dua A', 500),
    ])->and($cabangA->items)->toEqual([
        new PeringkatGuide(1, '081200000002', 'Dua A', 500),
        new PeringkatGuide(2, '081200000001', '', 300),
    ]);
});

it('breaks ties by first appearance', function (): void {
    cabangDenganBaris('Cabang A', [['081200000009', 'Belakangan', 100], ['081200000001', 'Duluan', 0]]);
    cabangDenganBaris('Cabang B', [['081200000001', '', 100]]);

    $items = app(RankingQuery::class)->ranking(null, null, 1, 50)->items;

    expect(array_map(static fn (PeringkatGuide $item): string => $item->telp, $items))
        ->toBe(['081200000009', '081200000001']);
});

it('numbers every guide including those with a zero total', function (): void {
    $id = cabangDenganBaris('Cabang A', [
        ['081200000001', 'Satu', 500],
        ['081200000002', 'Dua', 0],
        ['081200000003', 'Tiga', 0],
        ['081200000004', 'Empat', 0],
    ]);

    $halaman = app(RankingQuery::class)->ranking($id, null, 1, 50);

    expect(array_map(static fn (PeringkatGuide $item): array => [$item->no, $item->telp], $halaman->items))
        ->toBe([[1, '081200000001'], [2, '081200000002'], [3, '081200000003'], [4, '081200000004']])
        ->and($halaman->totalItems)->toBe(4);
});
