<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

interface RankingQuery
{
    /**
     * @return Halaman<PeringkatGuide>
     */
    public function ranking(?int $cabangId, ?string $q, int $page, int $pageSize): Halaman;
}
