<?php

declare(strict_types=1);

use App\Http\Controllers\SpaController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CookieAssertions;
use Tests\Support\SpaIndexFixture;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    SpaIndexFixture::install();
});

afterEach(function (): void {
    SpaIndexFixture::cleanUp();
});

it('serves the spa index for the app root and deep links', function (string $url): void {
    $response = get($url)->assertOk();

    expect($response->getContent())->toBe(SpaIndexFixture::HTML)
        ->and($response->headers->get('Content-Type'))->toBe('text/html; charset=UTF-8');
})->with([
    'akar' => '/app',
    'akar dengan garis miring' => '/app/',
    'detail cabang' => '/app/cabang/1',
    'dengan query' => '/app/cabang/1?tab=catatan&page=2',
]);

it('never uses the url path to choose a file', function (string $url): void {
    expect(get($url)->assertOk()->getContent())->toBe(SpaIndexFixture::HTML);
})->with([
    'traversal ter-encode' => '/app/..%2F..%2F.env',
    'berkas php' => '/app/index.php',
    'assets bukan di awal' => '/app/cabang/assets',
    'awalan mirip assets' => '/app/assets-lain',
]);

it('returns not found for missing build assets instead of the spa index', function (string $url): void {
    $response = get($url)->assertNotFound();

    expect($response->getContent())->not->toContain('spa-uji');
})->with([
    'aset tidak ada' => '/app/assets/tidak-ada.js',
    'aset di subfolder' => '/app/assets/fonts/tidak-ada.woff2',
    'folder assets' => '/app/assets',
    'folder assets dengan garis miring' => '/app/assets/',
]);

it('keeps serving the spa index for deep links next to the asset exclusion', function (): void {
    expect(get('/app/cabang/1')->assertOk()->getContent())->toBe(SpaIndexFixture::HTML);
});

it('sends no cookies on spa responses', function (): void {
    CookieAssertions::assertNone(get('/app/cabang/1')->assertOk()->baseResponse);
});

it('applies the security headers to spa responses', function (string $url): void {
    $response = get($url)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
        ->and($response->getContent())->toBe(SpaIndexFixture::HTML);
})->with([
    'deep link' => '/app/cabang/1',
    'index.html langsung' => '/app/index.html',
]);

it('rejects a foreign host on spa routes', function (): void {
    get('http://penyerang.test/app')->assertForbidden();
});

it('explains how to build the spa when the index is missing', function (): void {
    SpaIndexFixture::removeIndex();

    $response = get('/app/cabang/1')
        ->assertStatus(503)
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent())->toBe(SpaController::BUILD_MISSING)
        ->and($response->getContent())->toContain('npm run build');
    CookieAssertions::assertNone($response->baseResponse);
});

it('leaves the api untouched', function (): void {
    getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonStructure(['cabang_terunggah', 'guide_unik', 'total_belanja', 'perlu_dicek']);

    getJson('/api/v1/tidak-ada')
        ->assertNotFound()
        ->assertJson(['code' => 'TIDAK_DITEMUKAN']);
});
