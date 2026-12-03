<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\withHeader;
use function Pest\Laravel\withHeaders;

beforeEach(function (): void {
    config(['app.url' => 'http://127.0.0.1:8000']);

    Route::prefix('api/v1/uji')->group(function (): void {
        Route::get('baca', fn () => response()->noContent());
        Route::post('ubah', fn () => response()->noContent());
        Route::delete('hapus', fn () => response()->noContent());
    });
    Route::get('halaman-uji', fn () => 'ok');
});

it('accepts requests addressed to the application host', function (): void {
    get('http://127.0.0.1:8000/api/v1/uji/baca')->assertNoContent();
    post('http://127.0.0.1:8000/api/v1/uji/ubah')->assertNoContent();
});

it('rejects a foreign host header to block dns rebinding', function (string $url): void {
    getJson($url)
        ->assertForbidden()
        ->assertExactJson(['detail' => 'Permintaan dari asal ini tidak diizinkan.', 'code' => 'ASAL_TIDAK_DIIZINKAN']);
})->with([
    'host lain' => 'http://penyerang.test/api/v1/uji/baca',
    'port lain' => 'http://127.0.0.1:9000/api/v1/uji/baca',
    'nama localhost' => 'http://localhost:8000/api/v1/uji/baca',
]);

it('applies the host check to non api pages too', function (): void {
    get('http://penyerang.test/halaman-uji')->assertForbidden();
    get('http://127.0.0.1:8000/halaman-uji')->assertOk();
});

it('rejects state changing requests from a foreign origin', function (string $method, string $origin): void {
    withHeader('Origin', $origin)
        ->json($method, 'http://127.0.0.1:8000/api/v1/uji/'.($method === 'POST' ? 'ubah' : 'hapus'))
        ->assertForbidden()
        ->assertJson(['code' => 'ASAL_TIDAK_DIIZINKAN']);
})->with([
    ['POST', 'http://penyerang.test'],
    ['POST', 'http://127.0.0.1:5173'],
    ['POST', 'null'],
    ['DELETE', 'https://127.0.0.1:8000'],
]);

it('accepts state changing requests from the application origin', function (): void {
    withHeaders(['Origin' => 'http://127.0.0.1:8000', 'Sec-Fetch-Site' => 'same-origin'])
        ->post('http://127.0.0.1:8000/api/v1/uji/ubah')
        ->assertNoContent();
});

it('rejects state changing requests marked as cross site', function (): void {
    withHeader('Sec-Fetch-Site', 'cross-site')
        ->postJson('http://127.0.0.1:8000/api/v1/uji/ubah')
        ->assertForbidden();
});

it('allows reading from any origin because reads change nothing', function (): void {
    withHeaders(['Origin' => 'http://penyerang.test', 'Sec-Fetch-Site' => 'cross-site'])
        ->get('http://127.0.0.1:8000/api/v1/uji/baca')
        ->assertNoContent();
});

it('never sends cors headers', function (): void {
    $preflight = withHeaders([
        'Origin' => 'http://penyerang.test',
        'Access-Control-Request-Method' => 'POST',
    ])->options('http://127.0.0.1:8000/api/v1/uji/ubah');
    $read = withHeader('Origin', 'http://penyerang.test')->get('http://127.0.0.1:8000/api/v1/uji/baca');

    foreach ([$preflight, $read] as $response) {
        $corsHeaders = array_filter(
            array_keys($response->headers->all()),
            fn (string $name): bool => str_starts_with($name, 'access-control-'),
        );
        expect($corsHeaders)->toBe([]);
    }
});

it('adds security headers to every response', function (string $url): void {
    get($url)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('Content-Security-Policy');
})->with([
    'sukses' => 'http://127.0.0.1:8000/api/v1/uji/baca',
    'tidak ditemukan' => 'http://127.0.0.1:8000/api/v1/tidak-ada',
    'host ditolak' => 'http://penyerang.test/api/v1/uji/baca',
]);
