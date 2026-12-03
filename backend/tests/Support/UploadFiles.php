<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

final class UploadFiles
{
    /**
     * @var list<string>
     */
    private static array $paths = [];

    /**
     * @param  list<list<string|int|float|bool|null>>  $rows
     */
    public static function xlsx(array $rows, string $filename = 'cabang-contoh.xlsx', int $error = UPLOAD_ERR_OK): UploadedFile
    {
        $path = XlsxBuilder::write([['name' => 'Data', 'rows' => $rows]]);
        self::$paths[] = $path;

        return new UploadedFile($path, $filename, null, $error, true);
    }

    public static function raw(string $content, string $filename): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'rekap-test-');
        file_put_contents($path, $content);
        self::$paths[] = $path;

        return new UploadedFile($path, $filename, null, UPLOAD_ERR_OK, true);
    }

    public static function cleanUp(): void
    {
        $paths = self::$paths;
        self::$paths = [];
        gc_collect_cycles();

        foreach ($paths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
