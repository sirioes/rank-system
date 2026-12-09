<?php

declare(strict_types=1);

use App\Http\Server\PublicStaticFile;
use Tests\Support\PublicDirectoryFixture;

beforeEach(function (): void {
    PublicDirectoryFixture::create();
});

afterEach(function (): void {
    PublicDirectoryFixture::cleanUp();
});

it('serves existing build assets and the root files', function (string $requestUri): void {
    expect((new PublicStaticFile(PublicDirectoryFixture::publicPath()))->isServable($requestUri))->toBeTrue();
})->with([
    'aset' => '/app/assets/index-uji.js',
    'aset dengan query' => '/app/assets/index-uji.js?v=1',
    'aset di subfolder' => '/app/assets/fonts/uji.woff2',
    'favicon' => '/favicon.ico',
    'robots' => '/robots.txt',
    'nama dengan plus' => '/app/assets/font+uji.woff2',
    'nama dengan plus ter-encode' => '/app/assets/font%2Buji.woff2',
]);

it('sends everything else to laravel', function (string $requestUri): void {
    expect((new PublicStaticFile(PublicDirectoryFixture::publicPath()))->isServable($requestUri))->toBeFalse();
})->with([
    'akar' => '/',
    'folder app' => '/app',
    'folder assets' => '/app/assets/',
    'index.html' => '/app/index.html',
    'front controller' => '/index.php',
    'aset tidak ada' => '/app/assets/tidak-ada.js',
    'plus dibaca sebagai spasi' => '/app/assets/font%20uji.woff2',
    'traversal ke index.html' => '/app/assets/../index.html',
    'traversal keluar public' => '/../rahasia.txt',
    'traversal dari assets keluar public' => '/app/assets/../../../rahasia.txt',
    'traversal ter-encode' => '/app/assets/%2e%2e/index.html',
    'traversal ter-encode keluar public' => '/%2e%2e/rahasia.txt',
    'encode ganda' => '/app/assets/%252e%252e/index.html',
    'byte nul' => '/app/assets/index-uji.js%00',
    'byte nul di tengah' => '/app/assets/%00/../index-uji.js',
    'folder mirip assets' => '/app/assets-evil/index-uji.js',
    'backslash ke index.html' => '/app/assets\\..\\index.html',
    'backslash ter-encode ke index.html' => '/app/assets%5C..%5Cindex.html',
    'index.html huruf besar' => '/APP/INDEX.HTML',
    'index.html dengan titik di akhir' => '/app/index.html.',
    'index.html dengan spasi di akhir' => '/app/index.html%20',
    'aset dengan titik di akhir' => '/app/assets/index-uji.js.',
    'aset dengan spasi di akhir' => '/app/assets/index-uji.js%20',
]);

it('resolves windows path variants to the same asset only where the filesystem does', function (string $requestUri): void {
    expect((new PublicStaticFile(PublicDirectoryFixture::publicPath()))->isServable($requestUri))->toBe(PHP_OS_FAMILY === 'Windows');
})->with([
    'aset huruf besar' => '/APP/ASSETS/INDEX-UJI.JS',
    'aset dengan backslash' => '/app\\assets\\index-uji.js',
]);

it('rejects every path when the public directory does not exist', function (): void {
    expect((new PublicStaticFile(sys_get_temp_dir().'/rekap-tidak-ada'))->isServable('/favicon.ico'))->toBeFalse();
});

it('decodes the path like the php built-in server', function (string $requestUri, string $expected): void {
    expect(PublicStaticFile::decodePath($requestUri))->toBe($expected);
})->with([
    'plus tetap plus' => ['/app/a+b.js', '/app/a+b.js'],
    'plus ter-encode' => ['/app/a%2Bb.js', '/app/a+b.js'],
    'spasi' => ['/app/a%20b.js', '/app/a b.js'],
    'query dibuang' => ['/app/cabang/1?tab=catatan', '/app/cabang/1'],
    'encode ganda hanya sekali' => ['/app/%252e', '/app/%2e'],
]);
