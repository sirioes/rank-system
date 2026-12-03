<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

final class PhoneNormalizer
{
    private const int MIN_DIGITS = 9;

    private const string COUNTRY_CODE = '62';

    private const string MOBILE_PREFIX = '8';

    private const string LOCAL_PREFIX = '0';

    public function normalize(string|int|float|bool|null $value): ?string
    {
        if (is_float($value)) {
            if (! is_finite($value) || floor($value) !== $value) {
                return null;
            }
            $value = sprintf('%.0f', $value);
        }
        if ($value === null || is_bool($value)) {
            return null;
        }

        $digits = preg_replace('/\P{Nd}/u', '', (string) $value);
        if ($digits === null) {
            return null;
        }

        if (str_starts_with($digits, self::COUNTRY_CODE)) {
            $digits = self::LOCAL_PREFIX.substr($digits, strlen(self::COUNTRY_CODE));
        } elseif (str_starts_with($digits, self::MOBILE_PREFIX)) {
            $digits = self::LOCAL_PREFIX.$digits;
        }

        return mb_strlen($digits) >= self::MIN_DIGITS ? $digits : null;
    }
}
