<?php

declare(strict_types=1);

namespace App\Domain\Rekap\Ranking;

final class CompetitionRanker
{
    /**
     * @param  list<int>  $sortedTotals
     * @return list<int>
     */
    public function ranks(array $sortedTotals): array
    {
        $ranks = [];
        $rank = 0;
        foreach ($sortedTotals as $index => $total) {
            if ($index === 0 || $total !== $sortedTotals[$index - 1]) {
                $rank = $index + 1;
            }
            $ranks[] = $rank;
        }

        return $ranks;
    }
}
