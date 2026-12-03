<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use App\Application\Cabang\SpreadsheetInspector;
use App\Application\Exceptions\FileBukanXlsxException;
use ZipArchive;

final class ZipSpreadsheetInspector implements SpreadsheetInspector
{
    private const string ZIP_SIGNATURE = "PK\x03\x04";

    private const string WORKBOOK_ENTRY = 'xl/workbook.xml';

    private const int CHUNK_BYTES = 1048576;

    public function fitsUncompressed(string $path, int $maxBytes): bool
    {
        if (! $this->hasZipSignature($path)) {
            throw new FileBukanXlsxException;
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new FileBukanXlsxException;
        }

        try {
            if ($zip->locateName(self::WORKBOOK_ENTRY) === false) {
                throw new FileBukanXlsxException;
            }

            $total = 0;
            for ($index = 0; $index < $zip->count(); $index++) {
                $total += $this->entryBytes($zip, $index, $maxBytes - $total);
                if ($total > $maxBytes) {
                    return false;
                }
            }

            return true;
        } finally {
            $zip->close();
        }
    }

    private function entryBytes(ZipArchive $zip, int $index, int $remaining): int
    {
        $stream = $zip->getStreamIndex($index);
        if ($stream === false) {
            throw new FileBukanXlsxException;
        }

        try {
            $bytes = 0;
            while (! feof($stream) && $bytes <= $remaining) {
                $chunk = fread($stream, self::CHUNK_BYTES);
                if ($chunk === false) {
                    throw new FileBukanXlsxException;
                }
                $bytes += strlen($chunk);
            }

            return $bytes;
        } finally {
            fclose($stream);
        }
    }

    private function hasZipSignature(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            return fread($handle, strlen(self::ZIP_SIGNATURE)) === self::ZIP_SIGNATURE;
        } finally {
            fclose($handle);
        }
    }
}
