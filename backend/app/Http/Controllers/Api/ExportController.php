<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Exceptions\BelumAdaCabangException;
use App\Application\Exceptions\CabangTidakDitemukanException;
use App\Application\Export\GabungCabang;
use App\Application\Export\UnduhCabang;
use App\Http\Downloads\ExportFilename;
use Closure;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Support\Facades\Date;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class ExportController
{
    public const string XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const string TEMPORARY_PREFIX = 'rekap-export-';

    /**
     * @throws CabangTidakDitemukanException
     */
    #[Response(status: 200, description: 'File Excel rekap ranking', mediaType: self::XLSX_MIME, type: 'string', format: 'binary')]
    public function cabang(int $id, UnduhCabang $unduhCabang): BinaryFileResponse
    {
        $nama = '';
        $path = $this->build(function (string $path) use ($unduhCabang, $id, &$nama): void {
            $nama = $unduhCabang->handle($id, $path);
        });

        return $this->download($path, ExportFilename::cabang($nama, Date::now()->toDateTimeImmutable()));
    }

    /**
     * @throws BelumAdaCabangException
     */
    #[Response(status: 200, description: 'File Excel rekap ranking', mediaType: self::XLSX_MIME, type: 'string', format: 'binary')]
    public function gabungan(GabungCabang $gabungCabang): BinaryFileResponse
    {
        $path = $this->build(fn (string $path) => $gabungCabang->handle($path));

        return $this->download($path, ExportFilename::gabungan(Date::now()->toDateTimeImmutable()));
    }

    /**
     * @param  Closure(string): void  $write
     */
    private function build(Closure $write): string
    {
        set_time_limit(config()->integer('rekap.max_process_seconds'));
        $path = tempnam(sys_get_temp_dir(), self::TEMPORARY_PREFIX);
        if ($path === false) {
            throw new RuntimeException('File sementara tidak dapat dibuat.');
        }

        try {
            $write($path);
        } catch (Throwable $exception) {
            unlink($path);

            throw $exception;
        }

        return $path;
    }

    private function download(string $path, string $filename): BinaryFileResponse
    {
        return (new BinaryFileResponse($path, BinaryFileResponse::HTTP_OK, [
            'Content-Type' => self::XLSX_MIME,
            'Content-Disposition' => "attachment; filename=\"{$filename}\"; filename*=UTF-8''{$filename}",
        ]))->deleteFileAfterSend();
    }
}
