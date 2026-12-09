<?php

declare(strict_types=1);

namespace App\Http\Server;

final readonly class PublicStaticFile
{
    private const array ASSET_DIRECTORY = ['app', 'assets'];

    private const array ROOT_FILES = ['favicon.ico', 'robots.txt'];

    private const string NUL = "\0";

    public function __construct(private string $publicPath) {}

    public static function decodePath(string $requestUri): string
    {
        return rawurldecode((string) parse_url($requestUri, PHP_URL_PATH));
    }

    public function isServable(string $requestUri): bool
    {
        $path = self::decodePath($requestUri);
        $publicPath = realpath($this->publicPath);
        if ($publicPath === false || str_contains($path, self::NUL)) {
            return false;
        }

        $file = realpath($publicPath.$path);
        if ($file === false || ! is_file($file)) {
            return false;
        }

        return $this->isAsset($publicPath, $file) || $this->isRootFile($publicPath, $file);
    }

    private function isAsset(string $publicPath, string $file): bool
    {
        $assetDirectory = implode(DIRECTORY_SEPARATOR, [$publicPath, ...self::ASSET_DIRECTORY, '']);

        return str_starts_with($file, $assetDirectory);
    }

    private function isRootFile(string $publicPath, string $file): bool
    {
        $rootFiles = array_map(
            static fn (string $name): string => $publicPath.DIRECTORY_SEPARATOR.$name,
            self::ROOT_FILES,
        );

        return in_array($file, $rootFiles, true);
    }
}
