<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Filesystem\Filesystem;
use LogicException;

final class PublicDirectoryFixture
{
    private const array FILES = [
        'rahasia.txt',
        'public/index.php',
        'public/favicon.ico',
        'public/robots.txt',
        'public/app/index.html',
        'public/app/assets/index-uji.js',
        'public/app/assets/font+uji.woff2',
        'public/app/assets/fonts/uji.woff2',
        'public/app/assets-evil/index-uji.js',
    ];

    private static ?string $rootDirectory = null;

    public static function create(): void
    {
        $filesystem = new Filesystem;
        $rootDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rekap-public-'.bin2hex(random_bytes(8));
        foreach (self::FILES as $file) {
            $path = $rootDirectory.DIRECTORY_SEPARATOR.$file;
            $filesystem->ensureDirectoryExists(dirname($path));
            $filesystem->put($path, $file);
        }

        self::$rootDirectory = $rootDirectory;
    }

    public static function publicPath(): string
    {
        if (self::$rootDirectory === null) {
            throw new LogicException('Folder public uji belum dibuat.');
        }

        return self::$rootDirectory.DIRECTORY_SEPARATOR.'public';
    }

    public static function cleanUp(): void
    {
        if (self::$rootDirectory !== null) {
            (new Filesystem)->deleteDirectory(self::$rootDirectory);
        }

        self::$rootDirectory = null;
    }
}
