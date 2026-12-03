<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

use OverflowException;

final class TotalParser
{
    private const string GROUPED_THOUSANDS = '/^\d{1,3}(?:[.,]\d{3})+$/D';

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
        $cleaned = preg_replace('/rp\.?|'.PythonText::WHITESPACE_CLASS.'/iu', '', $value);
        if ($cleaned === null) {
            throw UnrecognizedTotalException::for($value);
        }

        $text = PythonText::asciiDigits($cleaned);
        if ($text === '') {
            return DecimalNumber::zero();
        }
        if (preg_match(self::GROUPED_THOUSANDS, $text) === 1) {
            return DecimalNumber::parse(str_replace(['.', ','], '', $text));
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
