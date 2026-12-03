<?php

declare(strict_types=1);

use App\Infrastructure\Spreadsheet\ZipSpreadsheetInspector;
use Tests\Support\XlsxBuilder;

function uncompressedBytes(string $path): int
{
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::RDONLY);
    $total = 0;
    for ($index = 0; $index < $zip->count(); $index++) {
        $total += strlen((string) $zip->getFromIndex($index));
    }
    $zip->close();

    return $total;
}

function forgeDeclaredSizes(string $path): void
{
    $data = (string) file_get_contents($path);
    foreach (["PK\x03\x04" => 22, "PK\x01\x02" => 24] as $signature => $offset) {
        $position = 0;
        while (($position = strpos($data, $signature, $position)) !== false) {
            $data = substr_replace($data, pack('V', 1), $position + $offset, 4);
            $position += strlen($signature);
        }
    }
    file_put_contents($path, $data);
}

it('counts real uncompressed bytes instead of the sizes a file declares', function (): void {
    $path = XlsxBuilder::write([['name' => 'Data', 'rows' => array_fill(0, 2000, ['nama fiktif', '081200000001', 50000])]]);
    $actual = uncompressedBytes($path);
    forgeDeclaredSizes($path);
    $inspector = new ZipSpreadsheetInspector;

    try {
        expect($inspector->fitsUncompressed($path, $actual - 1))->toBeFalse()
            ->and($inspector->fitsUncompressed($path, $actual))->toBeTrue();
    } finally {
        expect(unlink($path))->toBeTrue();
    }
});
