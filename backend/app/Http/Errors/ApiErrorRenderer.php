<?php

declare(strict_types=1);

namespace App\Http\Errors;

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

    public function __construct(private readonly int $maxUploadMb) {}

    public function render(Throwable $exception): ApiError
    {
        return match (true) {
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

    private function httpError(int $status): ApiError
    {
        [$code, $detail] = self::HTTP_ERRORS[$status] ?? self::GENERIC_HTTP_ERROR;

        return new ApiError($status, $code, $detail);
    }
}
