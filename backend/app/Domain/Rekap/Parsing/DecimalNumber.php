<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Parsing;

use InvalidArgumentException;
use OverflowException;
use Stringable;

final readonly class DecimalNumber implements Stringable
{
    private const string LITERAL = '/^([+-]?)(?=\.?\d)(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D';

    private const int SCALE_DECIMALS = 4;

    private const int THOUSAND_DECIMALS = 3;

    private const int MAX_SCALED_DIGITS = 18;

    private const int SCIENTIFIC_THRESHOLD = -6;

    private const int ROUND_UP_FROM = 5;

    private function __construct(
        private bool $negative,
        private string $coefficient,
        private int $exponent,
    ) {}

    public static function parse(string $literal): self
    {
        if (preg_match(self::LITERAL, $literal, $parts) !== 1) {
            throw new InvalidArgumentException('Bukan literal desimal.');
        }

        $fraction = $parts[3] ?? '';
        $coefficient = ltrim($parts[2].$fraction, '0');

        return new self(
            $parts[1] === '-',
            $coefficient === '' ? '0' : $coefficient,
            (int) ($parts[4] ?? 0) - strlen($fraction),
        );
    }

    public static function zero(): self
    {
        return new self(false, '0', 0);
    }

    public function isPositiveBelowThousand(): bool
    {
        return ! $this->negative
            && $this->coefficient !== '0'
            && $this->adjustedExponent() < self::THOUSAND_DECIMALS;
    }

    public function timesThousand(): self
    {
        if ($this->coefficient === '0') {
            return $this;
        }

        return new self($this->negative, $this->coefficient.str_repeat('0', self::THOUSAND_DECIMALS), $this->exponent);
    }

    public function toScaled(): int
    {
        $shift = $this->exponent + self::SCALE_DECIMALS;
        $kept = strlen($this->coefficient) + $shift;

        if ($shift >= 0) {
            $digits = $this->coefficient.str_repeat('0', $shift);
            $roundUp = false;
        } else {
            $digits = $kept > 0 ? substr($this->coefficient, 0, $kept) : '0';
            $firstDropped = $kept >= 0 ? (int) $this->coefficient[$kept] : 0;
            $roundUp = $firstDropped >= self::ROUND_UP_FROM;
        }

        $digits = ltrim($digits, '0');
        if (strlen($digits) > self::MAX_SCALED_DIGITS) {
            throw new OverflowException('Nominal terlalu besar.');
        }

        $scaled = (int) $digits + ($roundUp ? 1 : 0);

        return $this->negative ? -$scaled : $scaled;
    }

    public function __toString(): string
    {
        $length = strlen($this->coefficient);
        $leftDigits = $this->exponent + $length;
        $dotPlace = $this->exponent <= 0 && $leftDigits > self::SCIENTIFIC_THRESHOLD ? $leftDigits : 1;

        if ($dotPlace <= 0) {
            $text = '0.'.str_repeat('0', -$dotPlace).$this->coefficient;
        } elseif ($dotPlace >= $length) {
            $text = $this->coefficient.str_repeat('0', $dotPlace - $length);
        } else {
            $text = substr($this->coefficient, 0, $dotPlace).'.'.substr($this->coefficient, $dotPlace);
        }

        if ($leftDigits !== $dotPlace) {
            $text .= sprintf('E%+d', $leftDigits - $dotPlace);
        }

        return ($this->negative ? '-' : '').$text;
    }

    private function adjustedExponent(): int
    {
        return $this->exponent + strlen($this->coefficient) - 1;
    }
}
