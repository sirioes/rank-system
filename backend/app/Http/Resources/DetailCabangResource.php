<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\DetailCabang;
use App\Domain\Rekap\Ranking\Nominal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DetailCabangResource extends JsonResource
{
    public function __construct(
        private readonly DetailCabang $detail,
        private readonly ?string $peringatan = null,
    ) {
        parent::__construct($detail);
    }

    /**
     * @return array<string, int|float|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new CabangResource($this->detail->ringkasan))->toArray($request),
            'belanja_tertinggi' => Nominal::fromScaled($this->detail->belanjaTertinggiScaled),
            'rows_ok' => $this->detail->rowsOk,
            'rows_skipped' => $this->detail->rowsSkipped,
            'peringatan' => $this->peringatan,
        ];
    }
}
