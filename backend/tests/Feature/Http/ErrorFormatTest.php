<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\call;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    Route::prefix('api/v1/uji')->group(function (): void {
        Route::get('gagal', fn () => throw new RuntimeException('rahasia C:\\server\\path telp 081200000001'));
        Route::get('hanya-get', fn () => response()->noContent());
        Route::post('validasi', fn (Request $request) => $request->validate(['nama' => ['required']]));
        Route::get('konflik', fn () => abort(409));
        Route::get('kode-lain', fn () => abort(418));
        Route::get('respons-khusus', fn () => throw new HttpResponseException(response()->json(['khusus' => true], 202)));
    });
});

it('returns a not found error in the api format', function (): void {
    getJson('/api/v1/tidak-ada')
        ->assertNotFound()
        ->assertExactJson(['detail' => 'Alamat yang diminta tidak ditemukan.', 'code' => 'TIDAK_DITEMUKAN']);
});

it('hides exception details even when debug is enabled', function (bool $debug): void {
    config(['app.debug' => $debug]);

    getJson('/api/v1/uji/gagal')
        ->assertStatus(500)
        ->assertExactJson(['detail' => 'Terjadi kesalahan pada server.', 'code' => 'KESALAHAN_SERVER'])
        ->assertDontSee('rahasia')
        ->assertDontSee('081200000001')
        ->assertDontSee('trace');
})->with([false, true]);

it('returns validation errors in the api format', function (): void {
    postJson('/api/v1/uji/validasi')
        ->assertUnprocessable()
        ->assertExactJson(['detail' => 'Kolom nama wajib diisi.', 'code' => 'DATA_TIDAK_VALID']);
});

it('returns method not allowed in the api format', function (): void {
    postJson('/api/v1/uji/hanya-get')
        ->assertMethodNotAllowed()
        ->assertJson(['code' => 'METODE_TIDAK_DIIZINKAN']);
});

it('reports uploads above the php post limit as too large', function (): void {
    config(['rekap.max_upload_mb' => 4]);

    call('POST', '/api/v1/uji/validasi', server: ['CONTENT_LENGTH' => (string) PHP_INT_MAX, 'HTTP_ACCEPT' => 'application/json'])
        ->assertStatus(413)
        ->assertExactJson(['detail' => 'Ukuran file maksimal 4 MB.', 'code' => 'FILE_TERLALU_BESAR']);
});

it('refuses to serve requests without an application key', function (?string $key): void {
    config(['app.key' => $key]);

    getJson('/api/v1/uji/hanya-get')
        ->assertStatus(500)
        ->assertExactJson(['detail' => 'Terjadi kesalahan pada server.', 'code' => 'KESALAHAN_SERVER']);
})->with(['kosong' => '', 'tidak ada' => null]);

it('keeps the status of http exceptions', function (string $path, int $status, string $code): void {
    getJson('/api/v1/uji/'.$path)
        ->assertStatus($status)
        ->assertJson(['code' => $code])
        ->assertJsonCount(2);
})->with([
    'konflik' => ['konflik', 409, 'KONFLIK'],
    'status lain' => ['kode-lain', 418, 'PERMINTAAN_GAGAL'],
]);

it('passes ready made responses through unchanged', function (): void {
    getJson('/api/v1/uji/respons-khusus')
        ->assertStatus(202)
        ->assertExactJson(['khusus' => true]);
});

it('stops artisan serve from starting without an application key', function (): void {
    $argv = $_SERVER['argv'] ?? [];
    $_SERVER['argv'] = ['artisan', 'serve'];
    config(['app.key' => '']);

    try {
        expect(fn () => (new AppServiceProvider(app()))->boot())->toThrow(MissingAppKeyException::class);
    } finally {
        $_SERVER['argv'] = $argv;
    }
});
