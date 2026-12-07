<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UploadFiles;
use Tests\Support\XlsxBuilder;

use function Pest\Laravel\delete;
use function Pest\Laravel\getJson;
use function Pest\Laravel\json;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

afterEach(function (): void {
    UploadFiles::cleanUp();
    Date::setTestNow();
});

/**
 * @return list<list<string|int|float|bool|null>>
 */
function barisContoh(): array
{
    return [
        ['nama', 'telp', 'total belanja'],
        ['Guide Satu', '081200000001', 500000],
        ['Guide Dua', '081200000002', 750000],
        ['Guide Tiga', '081200000003', 750000],
        ['Guide Satu', '081200000001', 500000],
        ['Pendek', '0812', 1000],
        ['Kecil', '081200000004', 250],
        ['Diskon_100%', '081200000005', 100000],
    ];
}

/**
 * @param  array<string, string>  $fields
 * @param  list<list<string|int|float|bool|null>>|null  $rows
 * @return TestResponse<Response>
 */
function unggah(array $fields = [], ?array $rows = null, string $filename = 'cabang-contoh.xlsx'): TestResponse
{
    return post(
        '/api/v1/cabang',
        ['file' => UploadFiles::xlsx($rows ?? barisContoh(), $filename), ...$fields],
        ['Accept' => 'application/json'],
    );
}

/**
 * @param  TestResponse<Response>  $response
 */
function idCabang(TestResponse $response): int
{
    $id = $response->json('id');

    return is_int($id) ? $id : throw new UnexpectedValueException('Respons tanpa id.');
}

it('uploads a cabang and returns its summary', function (): void {
    $response = unggah();

    $response->assertCreated()->assertJson([
        'nama' => 'cabang-contoh',
        'filename' => 'cabang-contoh.xlsx',
        'guide' => 5,
        'total_belanja' => 2850000,
        'catatan' => 2,
        'belanja_tertinggi' => 1000000,
        'guide_teratas' => ['telp' => '081200000001', 'nama' => 'Guide Satu'],
        'rows_ok' => 6,
        'rows_skipped' => 1,
        'peringatan' => null,
    ]);
    expect($response->json('uploaded_at'))->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/')
        ->and(DB::table('transaksi')->count())->toBe(6)
        ->and(DB::table('catatan')->pluck('keterangan')->all())->toBe([
            'telp tidak valid, dilewati',
            '250 dikali 1000 -> 250000',
        ]);
});

it('uses the trimmed nama field when given', function (): void {
    unggah(['nama' => '  Cabang Utama  '])->assertCreated()->assertJson(['nama' => 'Cabang Utama']);
});

it('rejects a duplicate name regardless of case unless overwriting', function (): void {
    $first = idCabang(unggah(['nama' => 'Cabang Contoh']));

    unggah(['nama' => 'cabang CONTOH'])
        ->assertStatus(409)
        ->assertExactJson(['detail' => "Cabang 'cabang CONTOH' sudah ada.", 'code' => 'CABANG_SUDAH_ADA']);

    $second = idCabang(unggah(['nama' => 'cabang CONTOH', 'timpa' => 'true'], [
        ['telp', 'total'],
        ['081200000009', 5000],
    ])->assertCreated());

    expect($second)->not->toBe($first)
        ->and(DB::table('cabang')->count())->toBe(1)
        ->and(DB::table('transaksi')->pluck('telp')->all())->toBe(['081200000009'])
        ->and(DB::table('catatan')->count())->toBe(0);
});

it('warns when the same file was already uploaded for another cabang', function (): void {
    $file = UploadFiles::xlsx(barisContoh());
    post('/api/v1/cabang', ['file' => $file, 'nama' => 'Cabang A'], ['Accept' => 'application/json'])->assertCreated();

    post('/api/v1/cabang', ['file' => $file, 'nama' => 'Cabang B'], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJson(['peringatan' => "File ini sama dengan file cabang 'Cabang A'."]);
});

it('rejects files that are not xlsx', function (string $content, string $filename): void {
    post('/api/v1/cabang', ['file' => UploadFiles::raw($content, $filename)], ['Accept' => 'application/json'])
        ->assertStatus(400)
        ->assertExactJson(['detail' => 'File harus berupa Excel .xlsx yang valid.', 'code' => 'FILE_BUKAN_XLSX']);
})->with([
    'ekstensi lain' => ['nama,telp,total', 'cabang.csv'],
    'bukan zip' => ['bukan file excel', 'cabang.xlsx'],
    'zip tanpa workbook' => ["PK\x03\x04rusak", 'cabang.xlsx'],
]);

it('rejects files above the upload limit', function (): void {
    config(['rekap.max_upload_mb' => 0]);

    unggah()
        ->assertStatus(413)
        ->assertExactJson(['detail' => 'Ukuran file maksimal 0 MB.', 'code' => 'FILE_TERLALU_BESAR']);
});

it('rejects files that php refused because of their size', function (): void {
    config(['rekap.max_upload_mb' => 10]);

    post('/api/v1/cabang', ['file' => UploadFiles::xlsx(barisContoh(), error: UPLOAD_ERR_INI_SIZE)], ['Accept' => 'application/json'])
        ->assertStatus(413)
        ->assertExactJson(['detail' => 'Ukuran file maksimal 10 MB.', 'code' => 'FILE_TERLALU_BESAR']);
});

it('rejects files that expand beyond the uncompressed limit', function (): void {
    config(['rekap.max_uncompressed_mb' => 0]);

    unggah()
        ->assertStatus(413)
        ->assertExactJson(['detail' => 'Isi file melebihi 0 MB setelah diekstrak.', 'code' => 'FILE_TERLALU_BESAR']);
});

it('explains which headers are accepted when none is found', function (): void {
    unggah(rows: [['nama', 'keterangan'], ['Contoh', 'x']])
        ->assertUnprocessable()
        ->assertJson(['code' => 'HEADER_TIDAK_DITEMUKAN'])
        ->assertSee('no hp')
        ->assertSee('total belanja');
});

it('rejects a sheet without valid rows', function (): void {
    unggah(rows: [['telp', 'total'], ['0812', 5000]])
        ->assertUnprocessable()
        ->assertJson(['code' => 'TIDAK_ADA_BARIS_VALID']);

    expect(DB::table('cabang')->count())->toBe(0)
        ->and(DB::table('catatan')->count())->toBe(0);
});

it('rejects files with more rows than allowed and keeps nothing', function (): void {
    config(['rekap.max_rows' => 2]);

    unggah()
        ->assertUnprocessable()
        ->assertExactJson(['detail' => 'File berisi lebih dari 2 baris data.', 'code' => 'TERLALU_BANYAK_BARIS']);

    expect(DB::table('cabang')->count())->toBe(0)
        ->and(DB::table('transaksi')->count())->toBe(0);
});

it('requires a file', function (): void {
    post('/api/v1/cabang', [], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertExactJson(['detail' => 'Kolom file wajib diisi.', 'code' => 'DATA_TIDAK_VALID']);
});

it('does not report expected upload errors to the log', function (): void {
    Exceptions::fake();

    unggah(rows: [['nama'], ['Guide Satu']])->assertUnprocessable();

    Exceptions::assertNothingReported();
});

it('lists cabang from the newest upload', function (): void {
    unggah(['nama' => 'Cabang Lama']);
    Date::setTestNow(Date::now()->addMinute());
    unggah(['nama' => 'Cabang Baru']);

    $response = getJson('/api/v1/cabang')->assertOk();

    expect($response->json('items.*.nama'))->toBe(['Cabang Baru', 'Cabang Lama'])
        ->and(array_keys((array) $response->json('items.0')))
        ->toBe(['id', 'nama', 'filename', 'uploaded_at', 'guide', 'total_belanja', 'catatan']);
});

it('shows the detail of one cabang', function (): void {
    $id = idCabang(unggah(['nama' => 'Cabang Contoh']));

    getJson("/api/v1/cabang/{$id}")
        ->assertOk()
        ->assertJson(['id' => $id, 'nama' => 'Cabang Contoh', 'guide' => 5, 'belanja_tertinggi' => 1000000])
        ->assertJsonPath('guide_teratas', ['telp' => '081200000001', 'nama' => 'Guide Satu']);
});

it('picks the first inserted guide as top guide on a tie for the highest total', function (): void {
    $id = idCabang(unggah(rows: [
        ['nama', 'telp', 'total belanja'],
        ['Guide Dua', '081200000002', 750000],
        ['Guide Satu', '081200000001', 750000],
    ]));

    getJson("/api/v1/cabang/{$id}")
        ->assertOk()
        ->assertJsonPath('belanja_tertinggi', 750000)
        ->assertJsonPath('guide_teratas', ['telp' => '081200000002', 'nama' => 'Guide Dua']);
});

it('uses the first non-empty nama of the top guide', function (): void {
    $id = idCabang(unggah(rows: [
        ['nama', 'telp', 'total belanja'],
        ['', '081200000001', 500000],
        ['Guide Satu', '081200000001', 500000],
        ['', '081200000002', 100000],
    ]));

    getJson("/api/v1/cabang/{$id}")
        ->assertOk()
        ->assertJsonPath('guide_teratas', ['telp' => '081200000001', 'nama' => 'Guide Satu']);
});

it('returns an empty nama when the top guide has none', function (): void {
    $id = idCabang(unggah(rows: [
        ['nama', 'telp', 'total belanja'],
        ['', '081200000001', 500000],
    ]));

    getJson("/api/v1/cabang/{$id}")
        ->assertOk()
        ->assertJsonPath('guide_teratas', ['telp' => '081200000001', 'nama' => '']);
});

it('numbers guides by position with ties ordered by first appearance', function (): void {
    $id = idCabang(unggah());

    getJson("/api/v1/cabang/{$id}/ranking")
        ->assertOk()
        ->assertExactJson([
            'items' => [
                ['no' => 1, 'telp' => '081200000001', 'nama' => 'Guide Satu', 'total' => 1000000],
                ['no' => 2, 'telp' => '081200000002', 'nama' => 'Guide Dua', 'total' => 750000],
                ['no' => 3, 'telp' => '081200000003', 'nama' => 'Guide Tiga', 'total' => 750000],
                ['no' => 4, 'telp' => '081200000004', 'nama' => 'Kecil', 'total' => 250000],
                ['no' => 5, 'telp' => '081200000005', 'nama' => 'Diskon_100%', 'total' => 100000],
            ],
            'page' => 1,
            'page_size' => 50,
            'total_items' => 5,
            'total_belanja' => 2850000,
        ]);
});

it('keeps the full list number when searching', function (string $q, array $expected): void {
    $id = idCabang(unggah());

    $response = getJson("/api/v1/cabang/{$id}/ranking?q=".urlencode($q))->assertOk();

    expect($response->json('items.*.no'))->toBe(array_column($expected, 0))
        ->and($response->json('items.*.telp'))->toBe(array_column($expected, 1))
        ->and($response->json('total_items'))->toBe(count($expected));
})->with([
    'nama' => ['tiga', [[3, '081200000003']]],
    'awalan telp' => ['081200000004', [[4, '081200000004']]],
    'persen bukan wildcard' => ['%', [[5, '081200000005']]],
    'garis bawah bukan wildcard' => ['_1', [[5, '081200000005']]],
    'telp di tengah tidak cocok' => ['00000003', []],
]);

it('paginates the ranking', function (): void {
    $id = idCabang(unggah());

    getJson("/api/v1/cabang/{$id}/ranking?page=2&page_size=2")
        ->assertOk()
        ->assertJson(['page' => 2, 'page_size' => 2, 'total_items' => 5])
        ->assertJsonPath('items.0.no', 3)
        ->assertJsonPath('items.1.no', 4);
});

it('validates ranking parameters', function (string $query): void {
    $id = idCabang(unggah());

    getJson("/api/v1/cabang/{$id}/ranking?{$query}")
        ->assertUnprocessable()
        ->assertJson(['code' => 'DATA_TIDAK_VALID']);
})->with(['page=0', 'page_size=201', 'page=x']);

it('lists catatan of one cabang', function (): void {
    $id = idCabang(unggah());

    getJson("/api/v1/cabang/{$id}/catatan")
        ->assertOk()
        ->assertExactJson([
            'items' => [
                ['baris' => 6, 'keterangan' => 'telp tidak valid, dilewati', 'isi_asli' => "nama='Pendek' | telp='0812' | total=1000"],
                ['baris' => 7, 'keterangan' => '250 dikali 1000 -> 250000', 'isi_asli' => "nama='Kecil' | telp='081200000004' | total=250"],
            ],
            'page' => 1,
            'page_size' => 50,
            'total_items' => 2,
        ]);
});

it('deletes a cabang with all of its rows', function (): void {
    $id = idCabang(unggah());

    delete("/api/v1/cabang/{$id}")->assertNoContent();

    expect(DB::table('cabang')->count())->toBe(0)
        ->and(DB::table('transaksi')->count())->toBe(0)
        ->and(DB::table('catatan')->count())->toBe(0);
});

it('answers unknown cabang with a not found error', function (string $method, string $path): void {
    json($method, '/api/v1/cabang/999'.$path)
        ->assertNotFound()
        ->assertExactJson(['detail' => 'Cabang tidak ditemukan.', 'code' => 'CABANG_TIDAK_DITEMUKAN']);
})->with([
    ['GET', ''],
    ['GET', '/ranking'],
    ['GET', '/catatan'],
    ['DELETE', ''],
]);

it('counts skipped rows toward the row limit', function (): void {
    config(['rekap.max_rows' => 3]);

    unggah(rows: [['telp', 'total'], ['0812', 1], ['0813', 1], ['0814', 1], ['0815', 1]])
        ->assertUnprocessable()
        ->assertJson(['code' => 'TERLALU_BANYAK_BARIS']);

    expect(DB::table('catatan')->count())->toBe(0);
});

it('lists catatan in file order across sheets', function (): void {
    $path = XlsxBuilder::write([
        ['name' => 'Satu', 'rows' => [['telp', 'total'], ['x', 1], ['y', 1], ['z', 1], ['081200000001', 5000]]],
        ['name' => 'Dua', 'rows' => [['telp', 'total'], ['w', 1]]],
    ]);
    $file = new UploadedFile($path, 'dua-sheet.xlsx', null, UPLOAD_ERR_OK, true);

    try {
        $id = idCabang(post('/api/v1/cabang', ['file' => $file], ['Accept' => 'application/json'])->assertCreated());

        expect(getJson("/api/v1/cabang/{$id}/catatan")->json('items.*.baris'))->toBe([2, 3, 4, 2]);
    } finally {
        gc_collect_cycles();
        unlink($path);
    }
});

it('treats ids that do not fit an integer as unknown', function (): void {
    getJson('/api/v1/cabang/99999999999999999999')
        ->assertNotFound()
        ->assertJson(['code' => 'TIDAK_DITEMUKAN']);
});

it('rejects page numbers beyond the limit', function (): void {
    $id = idCabang(unggah());

    getJson("/api/v1/cabang/{$id}/ranking?page=1000001")
        ->assertUnprocessable()
        ->assertJson(['code' => 'DATA_TIDAK_VALID']);
});

it('rejects client file names that are too long or contain control characters', function (string $filename): void {
    post('/api/v1/cabang', ['file' => UploadFiles::xlsx(barisContoh(), $filename)], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertExactJson([
            'detail' => 'Nama file terlalu panjang atau berisi karakter yang tidak valid.',
            'code' => 'DATA_TIDAK_VALID',
        ]);
})->with([
    'terlalu panjang' => [str_repeat('a', 252).'.xlsx'],
    'karakter kontrol' => ["cabang\x01.xlsx"],
]);

it('searches names without regard to letter case', function (): void {
    $id = idCabang(unggah());

    expect(getJson("/api/v1/cabang/{$id}/ranking?q=GUIDE%20TIGA")->json('items.*.telp'))->toBe(['081200000003']);
});
