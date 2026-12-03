<?php

declare(strict_types=1);

namespace App\Application\Export;

use App\Domain\Rekap\Export\LogEntry;
use App\Domain\Rekap\Export\RankingEntry;
use Closure;

interface ExportQuery
{
    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function snapshot(Closure $work): mixed;

    public function cabang(int $id): ?CabangEkspor;

    /**
     * @return list<CabangEkspor>
     */
    public function cabangByUploadOrder(): array;

    /**
     * @return iterable<RankingEntry>
     */
    public function ranking(int $cabangId): iterable;

    /**
     * @param  list<int>  $cabangIds
     * @return iterable<RankingEntry>
     */
    public function gabungan(array $cabangIds): iterable;

    /**
     * @return iterable<LogEntry>
     */
    public function catatan(?int $cabangId): iterable;
}
