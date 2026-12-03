<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\UploadFiles;

use function Pest\Laravel\post;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeader;

uses(RefreshDatabase::class);

afterEach(function (): void {
    UploadFiles::cleanUp();
});

function unggahCabang(string $nama): void
{
    post('/api/v1/cabang', ['nama' => $nama, 'file' => UploadFiles::xlsx([
        ['telp', 'total'],
        ['081200000001', 100000],
        ['081200000002', 200000],
        ['0812', 5000],
    ])], ['Accept' => 'application/json'])->assertCreated();
}

/**
 * @return list<int>
 */
function jumlahBaris(): array
{
    return [DB::table('cabang')->count(), DB::table('transaksi')->count(), DB::table('catatan')->count()];
}

it('deletes every cabang, transaksi and catatan', function (): void {
    unggahCabang('Cabang A');
    unggahCabang('Cabang B');
    $migrations = DB::table('migrations')->count();

    postJson('/api/v1/admin/bersihkan-data', ['konfirmasi' => 'HAPUS SEMUA'])
        ->assertOk()
        ->assertExactJson(['cabang_dihapus' => 2, 'baris_dihapus' => 4]);

    expect(jumlahBaris())->toBe([0, 0, 0])
        ->and(DB::table('migrations')->count())->toBe($migrations);
});

it('reports zero when there is nothing to delete', function (): void {
    postJson('/api/v1/admin/bersihkan-data', ['konfirmasi' => 'HAPUS SEMUA'])
        ->assertOk()
        ->assertExactJson(['cabang_dihapus' => 0, 'baris_dihapus' => 0]);
});

it('keeps everything when the confirmation is not exact', function (array $body): void {
    unggahCabang('Cabang A');

    postJson('/api/v1/admin/bersihkan-data', $body)
        ->assertStatus(400)
        ->assertExactJson(['detail' => 'Ketik HAPUS SEMUA persis untuk menghapus seluruh data.', 'code' => 'KONFIRMASI_SALAH']);

    expect(jumlahBaris())->toBe([1, 2, 1]);
})->with([
    'huruf kecil' => [['konfirmasi' => 'hapus semua']],
    'spasi di akhir' => [['konfirmasi' => 'HAPUS SEMUA ']],
    'kosong' => [['konfirmasi' => '']],
    'tidak dikirim' => [[]],
]);

it('treats a confirmation that is not text as wrong', function (mixed $konfirmasi): void {
    postJson('/api/v1/admin/bersihkan-data', ['konfirmasi' => $konfirmasi])
        ->assertStatus(400)
        ->assertJson(['code' => 'KONFIRMASI_SALAH']);
})->with([
    'daftar' => [['HAPUS SEMUA']],
    'angka' => [1],
    'boolean' => [true],
]);

it('ignores a confirmation sent in the query string', function (): void {
    unggahCabang('Cabang A');

    postJson('/api/v1/admin/bersihkan-data?konfirmasi='.rawurlencode('HAPUS SEMUA'))
        ->assertStatus(400)
        ->assertJson(['code' => 'KONFIRMASI_SALAH']);

    expect(jumlahBaris())->toBe([1, 2, 1]);
});

it('still trims a field named konfirmasi on other routes', function (): void {
    Route::post('api/v1/uji/gema', fn (Request $request): array => ['konfirmasi' => $request->input('konfirmasi')]);

    postJson('/api/v1/uji/gema', ['konfirmasi' => ' ya '])->assertExactJson(['konfirmasi' => 'ya']);
});

it('cannot be triggered by another website', function (): void {
    unggahCabang('Cabang A');

    withHeader('Origin', 'http://penyerang.test')
        ->postJson('/api/v1/admin/bersihkan-data', ['konfirmasi' => 'HAPUS SEMUA'])
        ->assertForbidden()
        ->assertJson(['code' => 'ASAL_TIDAK_DIIZINKAN']);

    expect(jumlahBaris())->toBe([1, 2, 1]);
});
