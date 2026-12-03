<?php

declare(strict_types=1);

namespace App\Http\Errors;

use App\Application\Exceptions\ApplicationException;
use App\Application\Exceptions\BelumAdaCabangException;
use App\Application\Exceptions\CabangSudahAdaException;
use App\Application\Exceptions\CabangTidakDitemukanException;
use App\Application\Exceptions\FileBukanXlsxException;
use App\Application\Exceptions\FileTerlaluBesarException;
use App\Application\Exceptions\HeaderTidakDitemukanException;
use App\Application\Exceptions\KonfirmasiSalahException;
use App\Application\Exceptions\NamaCabangTidakValidException;
use App\Application\Exceptions\TerlaluBanyakBarisException;
use App\Application\Exceptions\TidakAdaBarisValidException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiErrorRenderer
{
    public const string API_PATTERN = 'api/*';

    private const array HTTP_ERRORS = [
        Response::HTTP_BAD_REQUEST => ['PERMINTAAN_TIDAK_VALID', 'Permintaan tidak valid.'],
        Response::HTTP_FORBIDDEN => ['AKSES_DITOLAK', 'Akses ditolak.'],
        Response::HTTP_NOT_FOUND => ['TIDAK_DITEMUKAN', 'Alamat yang diminta tidak ditemukan.'],
        Response::HTTP_METHOD_NOT_ALLOWED => ['METODE_TIDAK_DIIZINKAN', 'Metode permintaan tidak didukung untuk alamat ini.'],
        Response::HTTP_CONFLICT => ['KONFLIK', 'Permintaan bertentangan dengan data yang ada.'],
        Response::HTTP_TOO_MANY_REQUESTS => ['TERLALU_BANYAK_PERMINTAAN', 'Terlalu banyak permintaan. Coba lagi nanti.'],
        Response::HTTP_SERVICE_UNAVAILABLE => ['LAYANAN_TIDAK_TERSEDIA', 'Layanan sedang tidak tersedia.'],
    ];

    private const array GENERIC_HTTP_ERROR = ['PERMINTAAN_GAGAL', 'Permintaan tidak dapat diproses.'];

    private const array APPLICATION_ERRORS = [
        FileBukanXlsxException::class => [Response::HTTP_BAD_REQUEST, 'FILE_BUKAN_XLSX'],
        FileTerlaluBesarException::class => [Response::HTTP_REQUEST_ENTITY_TOO_LARGE, 'FILE_TERLALU_BESAR'],
        CabangSudahAdaException::class => [Response::HTTP_CONFLICT, 'CABANG_SUDAH_ADA'],
        HeaderTidakDitemukanException::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'HEADER_TIDAK_DITEMUKAN'],
        TidakAdaBarisValidException::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'TIDAK_ADA_BARIS_VALID'],
        TerlaluBanyakBarisException::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'TERLALU_BANYAK_BARIS'],
        NamaCabangTidakValidException::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'DATA_TIDAK_VALID'],
        CabangTidakDitemukanException::class => [Response::HTTP_NOT_FOUND, 'CABANG_TIDAK_DITEMUKAN'],
        KonfirmasiSalahException::class => [Response::HTTP_BAD_REQUEST, 'KONFIRMASI_SALAH'],
        BelumAdaCabangException::class => [Response::HTTP_CONFLICT, 'BELUM_ADA_CABANG'],
    ];

    public function __construct(private readonly int $maxUploadMb) {}

    /**
     * @return array{int, string}|null
     */
    public static function documented(string $exceptionClass): ?array
    {
        if (is_a($exceptionClass, ValidationException::class, true)) {
            return [Response::HTTP_UNPROCESSABLE_ENTITY, 'DATA_TIDAK_VALID'];
        }

        return self::APPLICATION_ERRORS[$exceptionClass] ?? null;
    }

    public function render(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof ApplicationException => $this->applicationError($exception),
            $exception instanceof ForeignOriginException => new ApiError(
                Response::HTTP_FORBIDDEN,
                'ASAL_TIDAK_DIIZINKAN',
                'Permintaan dari asal ini tidak diizinkan.',
            ),
            $exception instanceof PostTooLargeException => new ApiError(
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
                'FILE_TERLALU_BESAR',
                "Ukuran file maksimal {$this->maxUploadMb} MB.",
            ),
            $exception instanceof ValidationException => new ApiError(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'DATA_TIDAK_VALID',
                $exception->validator->errors()->first(),
            ),
            $exception instanceof HttpExceptionInterface => $this->httpError($exception->getStatusCode()),
            default => new ApiError(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'KESALAHAN_SERVER',
                'Terjadi kesalahan pada server.',
            ),
        };
    }

    private function applicationError(ApplicationException $exception): ApiError
    {
        [$status, $code] = self::APPLICATION_ERRORS[$exception::class]
            ?? [Response::HTTP_INTERNAL_SERVER_ERROR, 'KESALAHAN_SERVER'];

        return new ApiError($status, $code, $exception->getMessage());
    }

    private function httpError(int $status): ApiError
    {
        [$code, $detail] = self::HTTP_ERRORS[$status] ?? self::GENERIC_HTTP_ERROR;

        return new ApiError($status, $code, $detail);
    }
}
