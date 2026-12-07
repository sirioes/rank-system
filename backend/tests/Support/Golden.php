<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Rekap\Parsing\DecimalNumber;
use App\Domain\Rekap\Ranking\CompetitionRanker;
use App\Domain\Rekap\Reading\LogItem;
use App\Domain\Rekap\Reading\ParsedRow;
use RuntimeException;

final class Golden
{
    private const string INPUT_SUFFIX = '.input.json';

    private const string EXPECTED_SUFFIX = '.expected.json';

    private const array APPROVED_DEVIATIONS = [
        'format_total' => ['081200000032'],
    ];

    /**
     * @return list<string>
     */
    public static function cases(): array
    {
        $files = glob(self::directory().'/*'.self::INPUT_SUFFIX) ?: [];

        return array_map(static fn (string $file): string => basename($file, self::INPUT_SUFFIX), $files);
    }

    /**
     * @return list<string>
     */
    public static function deviatingTelp(string $case): array
    {
        return self::APPROVED_DEVIATIONS[$case] ?? [];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|float|bool|null>>}>
     */
    public static function sheets(string $case): array
    {
        $input = self::object(self::decode(self::directory().'/'.$case.self::INPUT_SUFFIX));

        return array_map(self::sheet(...), self::list($input['sheets'] ?? null));
    }

    /**
     * @return array{ranking: list<array{rank: int, telp: string, nama: string, total_scaled: int}>, log: list<array{row_no: int, keterangan: string, isi_asli: string}>}
     */
    public static function expected(string $case): array
    {
        $path = self::directory().'/'.$case.self::EXPECTED_SUFFIX;
        if (! is_file($path)) {
            throw new RuntimeException("{$case}.expected.json belum ada. Jalankan: python legacy/golden_generator.py");
        }

        $expected = self::object(self::decode($path));
        $excluded = self::deviatingTelp($case);

        return [
            'ranking' => array_values(array_filter(
                array_map(self::expectedEntry(...), self::list($expected['ranking'] ?? null)),
                static fn (array $entry): bool => ! in_array($entry['telp'], $excluded, true),
            )),
            'log' => array_values(array_filter(
                array_map(self::expectedLog(...), self::list($expected['log'] ?? null)),
                static fn (array $item): bool => ! self::mentionsTelp($item['isi_asli'], $excluded),
            )),
        ];
    }

    /**
     * @param  list<ParsedRow|LogItem>  $items
     * @param  list<string>  $excludedTelp
     * @return list<array{rank: int, telp: string, nama: string, total_scaled: int}>
     */
    public static function ranking(array $items, array $excludedTelp = []): array
    {
        $entries = [];
        foreach ($items as $item) {
            if (! $item instanceof ParsedRow || in_array($item->telp, $excludedTelp, true)) {
                continue;
            }
            $entry = $entries[$item->telp] ?? ['telp' => $item->telp, 'nama' => '', 'total_scaled' => 0, 'first' => count($entries)];
            $entry['total_scaled'] += $item->totalScaled;
            $entry['nama'] = $entry['nama'] === '' ? $item->nama : $entry['nama'];
            $entries[$item->telp] = $entry;
        }

        $sorted = array_values($entries);
        usort($sorted, static fn (array $a, array $b): int => [$b['total_scaled'], $a['first']] <=> [$a['total_scaled'], $b['first']]);
        $ranks = (new CompetitionRanker)->ranks(array_map(static fn (array $entry): int => $entry['total_scaled'], $sorted));

        return array_map(static fn (array $entry, int $rank): array => [
            'rank' => $rank,
            'telp' => $entry['telp'],
            'nama' => $entry['nama'],
            'total_scaled' => $entry['total_scaled'],
        ], $sorted, $ranks);
    }

    /**
     * @param  list<ParsedRow|LogItem>  $items
     * @param  list<string>  $excludedTelp
     * @return list<array{row_no: int, keterangan: string, isi_asli: string}>
     */
    public static function log(array $items, array $excludedTelp = []): array
    {
        $log = [];
        foreach ($items as $item) {
            if ($item instanceof LogItem && ! self::mentionsTelp($item->isiAsli, $excludedTelp)) {
                $log[] = ['row_no' => $item->rowNo, 'keterangan' => $item->keterangan, 'isi_asli' => $item->isiAsli];
            }
        }

        return $log;
    }

    /**
     * @return array{name: string, rows: list<list<string|int|float|bool|null>>}
     */
    private static function sheet(mixed $value): array
    {
        $sheet = self::object($value);

        return [
            'name' => self::string($sheet['name'] ?? null),
            'rows' => array_map(
                static fn (mixed $row): array => array_map(self::cell(...), self::list($row)),
                self::list($sheet['rows'] ?? null),
            ),
        ];
    }

    /**
     * @return array{rank: int, telp: string, nama: string, total_scaled: int}
     */
    private static function expectedEntry(mixed $value): array
    {
        $entry = self::object($value);

        return [
            'rank' => self::int($entry['rank'] ?? null),
            'telp' => self::string($entry['telp'] ?? null),
            'nama' => self::string($entry['nama'] ?? null),
            'total_scaled' => DecimalNumber::parse(self::string($entry['total'] ?? null))->toScaled(),
        ];
    }

    /**
     * @return array{row_no: int, keterangan: string, isi_asli: string}
     */
    private static function expectedLog(mixed $value): array
    {
        $item = self::object($value);

        return [
            'row_no' => self::int($item['row_no'] ?? null),
            'keterangan' => self::string($item['keterangan'] ?? null),
            'isi_asli' => self::string($item['isi_asli'] ?? null),
        ];
    }

    /**
     * @param  list<string>  $telp
     */
    private static function mentionsTelp(string $isiAsli, array $telp): bool
    {
        foreach ($telp as $value) {
            if (str_contains($isiAsli, "telp='{$value}'")) {
                return true;
            }
        }

        return false;
    }

    private static function directory(): string
    {
        return dirname(__DIR__).'/Fixtures/golden';
    }

    private static function decode(string $path): mixed
    {
        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private static function object(mixed $value): array
    {
        if (! is_array($value)) {
            throw self::invalid('objek');
        }

        $object = [];
        foreach ($value as $key => $item) {
            $object[(string) $key] = $item;
        }

        return $object;
    }

    /**
     * @return list<mixed>
     */
    private static function list(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw self::invalid('daftar');
        }

        return $value;
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw self::invalid('teks');
    }

    private static function int(mixed $value): int
    {
        return is_int($value) ? $value : throw self::invalid('bilangan bulat');
    }

    private static function cell(mixed $value): string|int|float|bool|null
    {
        return is_scalar($value) || $value === null ? $value : throw self::invalid('isi sel');
    }

    private static function invalid(string $expected): RuntimeException
    {
        return new RuntimeException("Fixture golden tidak valid: diharapkan {$expected}.");
    }
}
