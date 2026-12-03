<?php

declare(strict_types=1);

namespace App\Infrastructure\Spreadsheet;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;

final class OpenSpoutCellValue
{
    private const string EXCEL_EPOCH = '1899-12-30';

    private const string LEAP_BUG_END = '1900-02-28';

    private const string DATE_FORMAT = 'Y-m-d';

    private const string TIME_FORMAT = 'H:i:s';

    private const string NO_MICROSECONDS = '000000';

    private const int SECONDS_PER_MINUTE = 60;

    private const int SECONDS_PER_HOUR = 3600;

    private const int SECONDS_PER_DAY = 86400;

    public static function of(Cell $cell): string|int|float|bool|null
    {
        return match (true) {
            $cell instanceof Cell\EmptyCell => null,
            $cell instanceof Cell\ErrorCell => $cell->getRawValue(),
            $cell instanceof Cell\FormulaCell => self::scalar($cell->getComputedValue() ?? $cell->getValue()),
            default => self::scalar($cell->getValue()),
        };
    }

    /**
     * @param  array<mixed>|bool|DateInterval|DateTimeInterface|float|int|string|null  $value
     */
    private static function scalar(array|bool|DateInterval|DateTimeInterface|float|int|string|null $value): string|int|float|bool|null
    {
        return match (true) {
            $value instanceof DateTimeInterface => self::dateTimeText($value),
            $value instanceof DateInterval => self::intervalText($value),
            is_array($value) => null,
            default => $value,
        };
    }

    private static function dateTimeText(DateTimeInterface $value): string
    {
        $moment = DateTimeImmutable::createFromInterface($value);
        $epoch = new DateTimeImmutable(self::EXCEL_EPOCH, $moment->getTimezone());

        if ($moment->format(self::DATE_FORMAT) === self::EXCEL_EPOCH) {
            return self::withMicroseconds($moment, self::TIME_FORMAT);
        }
        if ($moment > $epoch && $moment < new DateTimeImmutable(self::LEAP_BUG_END, $moment->getTimezone())) {
            $moment = $moment->modify('+1 day');
        }

        return self::withMicroseconds($moment, self::DATE_FORMAT.' '.self::TIME_FORMAT);
    }

    private static function withMicroseconds(DateTimeImmutable $moment, string $format): string
    {
        return $moment->format('u') === self::NO_MICROSECONDS ? $moment->format($format) : $moment->format($format.'.u');
    }

    private static function intervalText(DateInterval $value): string
    {
        $seconds = $value->d * self::SECONDS_PER_DAY
            + $value->h * self::SECONDS_PER_HOUR
            + $value->i * self::SECONDS_PER_MINUTE
            + $value->s;
        if ($value->invert === 1) {
            $seconds = -$seconds;
        }

        $days = intdiv($seconds - ($seconds % self::SECONDS_PER_DAY + self::SECONDS_PER_DAY) % self::SECONDS_PER_DAY, self::SECONDS_PER_DAY);
        $rest = $seconds - $days * self::SECONDS_PER_DAY;
        $clock = sprintf(
            '%d:%02d:%02d',
            intdiv($rest, self::SECONDS_PER_HOUR),
            intdiv($rest % self::SECONDS_PER_HOUR, self::SECONDS_PER_MINUTE),
            $rest % self::SECONDS_PER_MINUTE,
        );

        return $days === 0 ? $clock : sprintf('%d day%s, %s', $days, abs($days) === 1 ? '' : 's', $clock);
    }
}
