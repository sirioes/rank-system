<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\RingkasanDashboard;
use App\Domain\Rekap\Ranking\Nominal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DashboardResource extends JsonResource
{
    public function __construct(private readonly RingkasanDashboard $ringkasan)
    {
        parent::__construct($ringkasan);
    }

    /**
     * @return array<string, int|float>
     */
    public function toArray(Request $request): array
    {
        return [
            'cabang_terunggah' => $this->ringkasan->cabangTerunggah,
            'guide_unik' => $this->ringkasan->guideUnik,
            'total_belanja' => Nominal::fromScaled($this->ringkasan->totalScaled),
            'perlu_dicek' => $this->ringkasan->perluDicek,
        ];
    }
}
