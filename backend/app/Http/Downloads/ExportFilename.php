<?php

declare(strict_types=1);

namespace App\Http\Downloads;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Str;

final class ExportFilename
{
    private const string TIMEZONE = 'Asia/Makassar';

    private const string TIMESTAMP_FORMAT = 'Ymd_His';

    private const string FALLBACK_SLUG = 'cabang';

    private const string GABUNGAN = 'gabungan';

    public static function cabang(string $nama, DateTimeImmutable $now): string
    {
        $slug = Str::slug($nama);

        return self::build($slug === '' ? self::FALLBACK_SLUG : $slug, $now);
    }

    public static function gabungan(DateTimeImmutable $now): string
    {
        return self::build(self::GABUNGAN, $now);
    }

    private static function build(string $slug, DateTimeImmutable $now): string
    {
        $timestamp = $now->setTimezone(new DateTimeZone(self::TIMEZONE))->format(self::TIMESTAMP_FORMAT);

        return "rekap_{$slug}_{$timestamp}.xlsx";
    }
}
