<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\Halaman;
use App\Application\Cabang\Query\PeringkatGuide;
use App\Domain\Rekap\Ranking\Nominal;
use Illuminate\Http\Request;

final class RankingResource extends PaginatedResource
{
    /**
     * @param  Halaman<PeringkatGuide>  $halaman
     */
    public function __construct(
        private readonly Halaman $halaman,
        private readonly int $totalBelanjaScaled,
    ) {
        parent::__construct($halaman);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => PeringkatResource::collection($this->halaman->items),
            ...self::pagination($this->halaman),
            'total_belanja' => Nominal::fromScaled($this->totalBelanjaScaled),
        ];
    }
}
