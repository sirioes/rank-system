<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

use InvalidArgumentException;

final class PythonText
{
    public const string WHITESPACE_CLASS = '[\x{9}-\x{d}\x{1c}-\x{20}\x{85}\x{a0}\x{1680}\x{2000}-\x{200a}\x{2028}\x{2029}\x{202f}\x{205f}\x{3000}]';

    private const string SHORTEST_ROUND_TRIP = '-1';

    private const int FIXED_NOTATION_MIN_EXPONENT = -4;

    private const int FIXED_NOTATION_MAX_EXPONENT = 16;

    private const array NAMED_ESCAPES = ['\\' => '\\\\', "\t" => '\t', "\n" => '\n', "\r" => '\r'];

    private const int MAX_BYTE_ESCAPE = 0xFF;

    private const int MAX_BMP_ESCAPE = 0xFFFF;

    private const int DIGITS_PER_BLOCK = 10;

    private const string NON_ASCII_DIGIT = '/[^0-9\P{Nd}]/u';

    private const string DECIMAL_DIGIT = '/^\p{Nd}$/u';

    public static function collapseWhitespace(string $text): string
    {
        return self::checked(preg_replace('/'.self::WHITESPACE_CLASS.'+/u', ' ', $text));
    }

    public static function strip(string $text): string
    {
        $whitespace = self::WHITESPACE_CLASS;

        return self::checked(preg_replace("/^{$whitespace}+|{$whitespace}+\$/uD", '', $text));
    }

    public static function asciiDigits(string $text): string
    {
        return self::checked(preg_replace_callback(
            self::NON_ASCII_DIGIT,
            static fn (array $match): string => (string) self::digitValue($match[0]),
            $text,
        ));
    }

    public static function isTruthy(string|int|float|bool|null $value): bool
    {
        return is_string($value) ? $value !== '' : (bool) $value;
    }

    public static function str(string|int|float|bool|null $value): string
    {
        return is_string($value) ? $value : self::repr($value);
    }

    public static function repr(string|int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => 'None',
            $value === true => 'True',
            $value === false => 'False',
            is_int($value) => (string) $value,
            is_float($value) => self::floatRepr($value),
            default => self::stringRepr($value),
        };
    }

    public static function floatRepr(float $value): string
    {
        if (is_nan($value)) {
            return 'nan';
        }
        if (is_infinite($value)) {
            return $value > 0 ? 'inf' : '-inf';
        }
        if ($value === 0.0) {
            return fdiv(1, $value) < 0 ? '-0.0' : '0.0';
        }

        [$digits, $exponent] = self::shortestDigits(abs($value));
        $sign = $value < 0 ? '-' : '';

        if ($exponent < self::FIXED_NOTATION_MIN_EXPONENT || $exponent >= self::FIXED_NOTATION_MAX_EXPONENT) {
            $mantissa = strlen($digits) > 1 ? $digits[0].'.'.substr($digits, 1) : $digits;

            return sprintf('%s%se%s%02d', $sign, $mantissa, $exponent < 0 ? '-' : '+', abs($exponent));
        }

        return $sign.self::fixedNotation($digits, $exponent);
    }

    /**
     * @return array{string, int}
     */
    private static function shortestDigits(float $value): array
    {
        $previous = ini_set('serialize_precision', self::SHORTEST_ROUND_TRIP);
        try {
            $exported = var_export($value, true);
        } finally {
            ini_set('serialize_precision', $previous === false ? self::SHORTEST_ROUND_TRIP : $previous);
        }

        [$mantissa, $exponent] = array_pad(explode('E', $exported), 2, '0');
        [$integerPart, $fractionPart] = array_pad(explode('.', $mantissa), 2, '');
        $integerPart = ltrim($integerPart, '0');

        if ($integerPart !== '') {
            $digits = rtrim($integerPart.$fractionPart, '0');

            return [$digits, strlen($integerPart) - 1 + (int) $exponent];
        }

        $significant = ltrim($fractionPart, '0');

        return [rtrim($significant, '0'), strlen($significant) - strlen($fractionPart) - 1 + (int) $exponent];
    }

    private static function fixedNotation(string $digits, int $exponent): string
    {
        if ($exponent < 0) {
            return '0.'.str_repeat('0', -$exponent - 1).$digits;
        }

        $integerLength = $exponent + 1;
        $integerPart = str_pad(substr($digits, 0, $integerLength), $integerLength, '0');
        $fractionPart = substr($digits, $integerLength);

        return $integerPart.'.'.($fractionPart === '' ? '0' : $fractionPart);
    }

    private static function stringRepr(string $value): string
    {
        $quote = str_contains($value, "'") && ! str_contains($value, '"') ? '"' : "'";
        $escaped = '';
        foreach (mb_str_split($value) as $character) {
            $escaped .= self::escapeCharacter($character, $quote);
        }

        return $quote.$escaped.$quote;
    }

    private static function escapeCharacter(string $character, string $quote): string
    {
        if ($character === $quote) {
            return '\\'.$character;
        }
        if (isset(self::NAMED_ESCAPES[$character])) {
            return self::NAMED_ESCAPES[$character];
        }
        if ($character === ' ' || preg_match('/^[\p{C}\p{Z}]$/u', $character) !== 1) {
            return $character;
        }

        $codePoint = mb_ord($character);

        return match (true) {
            $codePoint <= self::MAX_BYTE_ESCAPE => sprintf('\x%02x', $codePoint),
            $codePoint <= self::MAX_BMP_ESCAPE => sprintf('\u%04x', $codePoint),
            default => sprintf('\U%08x', $codePoint),
        };
    }

    private static function digitValue(string $digit): int
    {
        $codePoint = mb_ord($digit);
        $zero = $codePoint;
        while (preg_match(self::DECIMAL_DIGIT, mb_chr($zero - 1)) === 1) {
            $zero--;
        }

        return ($codePoint - $zero) % self::DIGITS_PER_BLOCK;
    }

    private static function checked(?string $result): string
    {
        return $result ?? throw new InvalidArgumentException('Teks bukan UTF-8 yang valid.');
    }
}
