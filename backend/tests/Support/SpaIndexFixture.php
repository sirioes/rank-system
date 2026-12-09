<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Controllers\SpaController;

final class SpaIndexFixture
{
    public const string HTML = '<!doctype html><html><body><div id="root">spa-uji</div></body></html>';

    private static ?string $publicDirectory = null;

    public static function install(): void
    {
        $publicDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rekap-spa-'.bin2hex(random_bytes(8));
        $indexPath = $publicDirectory.DIRECTORY_SEPARATOR.SpaController::INDEX;
        mkdir(dirname($indexPath), 0777, true);
        file_put_contents($indexPath, self::HTML);

        self::$publicDirectory = $publicDirectory;
        app()->usePublicPath($publicDirectory);
    }

    public static function removeIndex(): void
    {
        if (self::$publicDirectory === null) {
            return;
        }

        $indexPath = self::$publicDirectory.DIRECTORY_SEPARATOR.SpaController::INDEX;
        if (is_file($indexPath)) {
            unlink($indexPath);
        }
    }

    public static function cleanUp(): void
    {
        $publicDirectory = self::$publicDirectory;
        if ($publicDirectory === null) {
            return;
        }

        self::removeIndex();
        $buildDirectory = dirname($publicDirectory.DIRECTORY_SEPARATOR.SpaController::INDEX);
        foreach ([$buildDirectory, $publicDirectory] as $directory) {
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }

        self::$publicDirectory = null;
    }
}
