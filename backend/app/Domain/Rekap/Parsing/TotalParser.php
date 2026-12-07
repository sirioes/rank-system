<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

use OverflowException;

final class TotalParser
{
    private const string GROUPED_THOUSANDS = '/^\d{1,3}(?:[.,]\d{3})+$/D';

    private const string DOT_THOUSANDS_COMMA_DECIMAL = '/^\d{1,3}(?:\.\d{3})+,\d+$/D';

    private const string COMMA_THOUSANDS_DOT_DECIMAL = '/^\d{1,3}(?:,\d{3})+\.\d+$/D';

    private const string DASH = '[-\x{2012}-\x{2015}\x{2212}]';

    private const string CURRENCY = 'rp\.?|idr';

    private const string PYTHON_FLOAT = '/^[+-]?(?:(?:\d(?:_?\d)*)?\.\d(?:_?\d)*|\d(?:_?\d)*\.?)(?:[eE][+-]?\d(?:_?\d)*)?$/D';

    public function parse(string|int|float|bool|null $value): DecimalNumber
    {
        $number = $this->toDecimal($value);

        try {
            $number->toScaled();
        } catch (OverflowException) {
            throw UnrecognizedTotalException::tooLarge($value);
        }

        return $number;
    }

    private function toDecimal(string|int|float|bool|null $value): DecimalNumber
    {
        return match (true) {
            $value === null, is_bool($value) => DecimalNumber::zero(),
            is_int($value) => DecimalNumber::parse((string) $value),
            is_float($value) => $this->fromFloat($value, $value),
            default => $this->fromText($value),
        };
    }

    private function fromText(string $value): DecimalNumber
    {
        $cleaned = preg_replace('/'.self::CURRENCY.'|'.PythonText::WHITESPACE_CLASS.'/iu', '', $value);
        if ($cleaned === null) {
            throw UnrecognizedTotalException::for($value);
        }

        $text = PythonText::asciiDigits($cleaned);
        $text = preg_replace('/[.,]'.self::DASH.'$/uD', '', $text) ?? $text;
        if ($text === '' || preg_match('/^'.self::DASH.'+$/uD', $text) === 1) {
            return DecimalNumber::zero();
        }

        if (preg_match(self::GROUPED_THOUSANDS, $text) === 1) {
            return DecimalNumber::parse(str_replace(['.', ','], '', $text));
        }
        if (preg_match(self::DOT_THOUSANDS_COMMA_DECIMAL, $text) === 1) {
            return DecimalNumber::parse(str_replace(['.', ','], ['', '.'], $text));
        }
        if (preg_match(self::COMMA_THOUSANDS_DOT_DECIMAL, $text) === 1) {
            return DecimalNumber::parse(str_replace(',', '', $text));
        }

        $candidate = str_replace(',', '.', $text);
        if (preg_match(self::PYTHON_FLOAT, $candidate) !== 1) {
            throw UnrecognizedTotalException::for($value);
        }

        return $this->fromFloat((float) str_replace('_', '', $candidate), $value);
    }

    private function fromFloat(float $number, string|float $original): DecimalNumber
    {
        if (! is_finite($number)) {
            throw UnrecognizedTotalException::for($original);
        }

        return DecimalNumber::parse(PythonText::floatRepr($number));
    }
}
