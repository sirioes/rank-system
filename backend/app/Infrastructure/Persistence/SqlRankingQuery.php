<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Cabang\Query\Halaman;
use App\Application\Cabang\Query\PeringkatGuide;
use App\Application\Cabang\Query\RankingQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SqlRankingQuery implements RankingQuery
{
    private const string LIKE_ESCAPE = '!';

    private const array LIKE_SPECIAL = ['!', '%', '_'];

    private const string TELP_STARTS_WITH = "telp LIKE ? ESCAPE '!'";

    private const string NAMA_CONTAINS = "LOWER(nama) LIKE LOWER(?) ESCAPE '!'";

    public function ranking(?int $cabangId, ?string $q, int $page, int $pageSize): Halaman
    {
        $ranked = $this->filtered($cabangId, $q);
        $totalItems = (clone $ranked)->count();

        $rows = $ranked
            ->orderByDesc('total_scaled')
            ->orderBy('first_id')
            ->limit($pageSize)
            ->offset(($page - 1) * $pageSize)
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $items[] = new PeringkatGuide(
                Column::int($row, 'peringkat'),
                Column::string($row, 'telp'),
                is_string($row->nama ?? null) ? $row->nama : '',
                Column::int($row, 'total_scaled'),
            );
        }

        return new Halaman($items, $page, $pageSize, $totalItems);
    }

    private function filtered(?int $cabangId, ?string $q): Builder
    {
        $query = DB::query()->fromSub(RankingSql::ranked($cabangId), 'ranked');
        if ($q === null || $q === '') {
            return $query;
        }

        $escaped = str_replace(
            self::LIKE_SPECIAL,
            array_map(static fn (string $character): string => self::LIKE_ESCAPE.$character, self::LIKE_SPECIAL),
            $q,
        );

        return $query->where(function (Builder $condition) use ($escaped): void {
            $condition
                ->whereRaw(self::TELP_STARTS_WITH, [$escaped.'%'])
                ->orWhereRaw(self::NAMA_CONTAINS, ['%'.$escaped.'%']);
        });
    }
}
