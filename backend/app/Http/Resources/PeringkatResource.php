<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\PeringkatGuide;
use App\Domain\Rekap\Ranking\Nominal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PeringkatResource extends JsonResource
{
    public function __construct(private readonly PeringkatGuide $peringkat)
    {
        parent::__construct($peringkat);
    }

    /**
     * @return array{rank: int, telp: string, nama: string, total: int|float}
     */
    public function toArray(Request $request): array
    {
        return [
            'rank' => $this->peringkat->rank,
            'telp' => $this->peringkat->telp,
            'nama' => $this->peringkat->nama,
            'total' => Nominal::fromScaled($this->peringkat->totalScaled),
        ];
    }
}
