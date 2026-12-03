<?php

declare(strict_types=1);

use App\Domain\Rekap\Export\SpreadsheetWriter;
use App\Domain\Rekap\Export\Workbook;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UploadFiles;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

afterEach(function (): void {
    UploadFiles::cleanUp();
    Date::setTestNow();
});

/**
 * @param  list<list<string|int|float|bool|null>>  $rows
 */
function unggahUntukEkspor(string $nama, array $rows): int
{
    $id = post('/api/v1/cabang', ['nama' => $nama, 'file' => UploadFiles::xlsx($rows)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->json('id');

    return is_int($id) ? $id : throw new UnexpectedValueException('Respons tanpa id.');
}

/**
 * @param  TestResponse<Response>  $response
 * @return array<string, list<list<string|int|float|bool|null>>>
 */
function bacaUnduhan(TestResponse $response): array
{
    $file = $response->baseResponse;
    if (! $file instanceof BinaryFileResponse) {
        throw new UnexpectedValueException('Respons bukan file.');
    }
    $path = $file->getFile()->getPathname();

    $zip = new ZipArchive;
    $zip->open($path);
    preg_match_all('/<sheet name="([^"]*)"/', (string) $zip->getFromName('xl/workbook.xml'), $matches);
    $zip->close();

    $sheets = [];
    foreach ((new OpenSpoutSource)->sheets($path) as $index => $rows) {
        $sheets[html_entity_decode($matches[1][$index])] = iterator_to_array($rows, false);
    }
    gc_collect_cycles();
    unlink($path);

    return $sheets;
}

it('downloads the ranking of one cabang', function (): void {
    Date::setTestNow('2026-12-03 01:02:03');
    $id = unggahUntukEkspor('Cabang Utama', [
        ['nama', 'telp', 'total'],
        ['=1+1', '081200000001', 500000],
        ['Guide Dua', '081200000002', 750000],
        ['Guide Satu', '081200000001', 500000],
        ['Pendek', '0812', 1000],
    ]);

    $response = get("/api/v1/cabang/{$id}/export.xlsx")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeader(
            'Content-Disposition',
            "attachment; filename=\"rekap_cabang-utama_20261203_090203.xlsx\"; filename*=UTF-8''rekap_cabang-utama_20261203_090203.xlsx",
        );

    expect(bacaUnduhan($response))->toBe([
        'Ranking' => [
            ['Rank', 'Telp', 'Nama', 'Total Belanja'],
            [1, '081200000001', '=1+1', 1000000],
            [2, '081200000002', 'Guide Dua', 750000],
            [],
            ['TOTAL', null, null, 1750000],
        ],
        'Log' => [
            ['Baris', 'Keterangan', 'Isi Asli'],
            [5, 'telp tidak valid, dilewati', "nama='Pendek' | telp='0812' | total=1000"],
        ],
    ]);
});

it('leaves out the log sheet when a cabang has no catatan', function (): void {
    $id = unggahUntukEkspor('Cabang Bersih', [['telp', 'total'], ['081200000001', 5000]]);

    expect(array_keys(bacaUnduhan(get("/api/v1/cabang/{$id}/export.xlsx")->assertOk())))->toBe(['Ranking']);
});

it('combines every cabang into one ranked workbook', function (): void {
    Date::setTestNow('2026-12-03 00:00:00');
    unggahUntukEkspor('Cabang A', [['nama', 'telp', 'total'], ['Satu', '081200000001', 300000], ['Dua', '081200000002', 500000]]);
    Date::setTestNow('2026-12-03 00:05:00');
    unggahUntukEkspor('Gabungan', [['nama', 'telp', 'total'], ['', '081200000001', 300000], ['Tiga', '081200000003', 100000], ['x', 'abc', 1]]);

    $response = get('/api/v1/gabungan/export.xlsx')->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('rekap_gabungan_20261203_')
        ->and(bacaUnduhan($response))->toBe([
            'Gabungan' => [
                ['Rank', 'Telp', 'Nama', 'Total Belanja', 'Cabang A', 'Gabungan'],
                [1, '081200000001', 'Satu', 600000, 300000, 300000],
                [2, '081200000002', 'Dua', 500000, 500000, null],
                [3, '081200000003', 'Tiga', 100000, null, 100000],
                [],
                ['TOTAL', null, null, 1200000, 800000, 400000],
            ],
            'Cabang A' => [
                ['Rank', 'Telp', 'Nama', 'Total Belanja'],
                [1, '081200000002', 'Dua', 500000],
                [2, '081200000001', 'Satu', 300000],
                [],
                ['TOTAL', null, null, 800000],
            ],
            'Gabungan (2)' => [
                ['Rank', 'Telp', 'Nama', 'Total Belanja'],
                [1, '081200000001', null, 300000],
                [2, '081200000003', 'Tiga', 100000],
                [],
                ['TOTAL', null, null, 400000],
            ],
            'Log' => [
                ['Cabang', 'Baris', 'Keterangan', 'Isi Asli'],
                ['Gabungan', 4, 'telp tidak valid, dilewati', "nama='x' | telp='abc' | total=1"],
            ],
        ]);
});

it('refuses to combine when no cabang exists', function (): void {
    getJson('/api/v1/gabungan/export.xlsx')
        ->assertStatus(409)
        ->assertExactJson(['detail' => 'Belum ada cabang yang dapat digabung.', 'code' => 'BELUM_ADA_CABANG']);
});

it('answers an unknown cabang with a not found error', function (): void {
    getJson('/api/v1/cabang/999/export.xlsx')
        ->assertNotFound()
        ->assertJson(['code' => 'CABANG_TIDAK_DITEMUKAN']);
});

it('falls back to a generic slug for names without letters or digits', function (): void {
    Date::setTestNow('2026-12-03 01:02:03');
    $id = unggahUntukEkspor('***', [['telp', 'total'], ['081200000001', 5000]]);

    expect(get("/api/v1/cabang/{$id}/export.xlsx")->assertOk()->headers->get('Content-Disposition'))
        ->toContain('filename="rekap_cabang_20261203_090203.xlsx"');
});

it('names sheets after cabang even when they look like default sheet names', function (): void {
    unggahUntukEkspor('Sheet3', [['telp', 'total'], ['081200000001', 5000]]);
    unggahUntukEkspor('Sheet2', [['telp', 'total'], ['081200000002', 4000]]);

    expect(array_keys(bacaUnduhan(get('/api/v1/gabungan/export.xlsx')->assertOk())))
        ->toBe(['Gabungan', 'Sheet3', 'Sheet2']);
});

it('answers with an error and keeps no file when writing fails', function (): void {
    unggahUntukEkspor('Cabang A', [['telp', 'total'], ['081200000001', 5000]]);
    app()->bind(SpreadsheetWriter::class, fn (): SpreadsheetWriter => new class implements SpreadsheetWriter
    {
        public function write(Workbook $workbook, string $target): void
        {
            file_put_contents($target, 'sebagian');

            throw new RuntimeException('gagal di tengah');
        }
    });
    $before = glob(sys_get_temp_dir().'/rekap-export-*') ?: [];

    getJson('/api/v1/gabungan/export.xlsx')
        ->assertStatus(500)
        ->assertExactJson(['detail' => 'Terjadi kesalahan pada server.', 'code' => 'KESALAHAN_SERVER']);

    expect(glob(sys_get_temp_dir().'/rekap-export-*') ?: [])->toBe($before);
});
