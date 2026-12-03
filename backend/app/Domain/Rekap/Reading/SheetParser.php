<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Reading;

use App\Domain\Rekap\Parsing\ColumnFinder;
use App\Domain\Rekap\Parsing\PhoneNormalizer;
use App\Domain\Rekap\Parsing\PythonText;
use App\Domain\Rekap\Parsing\ThousandsFixer;
use App\Domain\Rekap\Parsing\TotalParser;
use App\Domain\Rekap\Parsing\UnrecognizedTotalException;
use Generator;

final class SheetParser
{
    public const int HEADER_SCAN = 20;

    private const string INVALID_TELP = 'telp tidak valid, dilewati';

    private const string SKIPPED_SUFFIX = ', dilewati';

    private const string THOUSANDS_FIXED = '%s dikali 1000 -> %s';

    private const string FIELD_SEPARATOR = ' | ';

    public function __construct(
        private readonly ColumnFinder $columnFinder = new ColumnFinder,
        private readonly PhoneNormalizer $phoneNormalizer = new PhoneNormalizer,
        private readonly TotalParser $totalParser = new TotalParser,
        private readonly ThousandsFixer $thousandsFixer = new ThousandsFixer,
    ) {}

    /**
     * @param  iterable<int, list<string|int|float|bool|null>>  $rows
     * @return Generator<int, ParsedRow|LogItem, mixed, bool>
     */
    public function parse(iterable $rows): Generator
    {
        $columns = [];
        foreach ($rows as $rowNo => $cells) {
            if ($columns === []) {
                if ($rowNo > self::HEADER_SCAN) {
                    return false;
                }
                $columns = $this->columnFinder->find($cells);

                continue;
            }

            $raw = [];
            foreach ($columns as $key => $index) {
                $raw[$key] = $cells[$index] ?? null;
            }

            yield from $this->parseRow($rowNo, $raw);
        }

        return $columns !== [];
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $raw
     * @return Generator<int, ParsedRow|LogItem, mixed, void>
     */
    private function parseRow(int $rowNo, array $raw): Generator
    {
        if ($this->isBlank($raw)) {
            return;
        }

        $isiAsli = $this->describe($raw);

        $telp = $this->phoneNormalizer->normalize($raw[ColumnFinder::TELP] ?? null);
        if ($telp === null) {
            yield new LogItem($rowNo, self::INVALID_TELP, $isiAsli, true);

            return;
        }

        try {
            $asli = $this->totalParser->parse($raw[ColumnFinder::TOTAL] ?? null);
        } catch (UnrecognizedTotalException $exception) {
            yield new LogItem($rowNo, $exception->getMessage().self::SKIPPED_SUFFIX, $isiAsli, true);

            return;
        }

        $total = $this->thousandsFixer->fix($asli);
        if ($total !== $asli) {
            yield new LogItem($rowNo, sprintf(self::THOUSANDS_FIXED, $asli, $total), $isiAsli, false);
        }

        yield new ParsedRow($rowNo, $telp, $this->nama($raw[ColumnFinder::NAMA] ?? null), $total->toScaled());
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $raw
     */
    private function isBlank(array $raw): bool
    {
        foreach ($raw as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $raw
     */
    private function describe(array $raw): string
    {
        $fields = [];
        foreach ($raw as $key => $value) {
            $fields[] = $key.'='.PythonText::repr($value);
        }

        return implode(self::FIELD_SEPARATOR, $fields);
    }

    private function nama(string|int|float|bool|null $value): string
    {
        $text = PythonText::isTruthy($value) ? PythonText::str($value) : '';

        return PythonText::strip(PythonText::collapseWhitespace($text));
    }
}
