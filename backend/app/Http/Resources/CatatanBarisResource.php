<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\CatatanBaris;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CatatanBarisResource extends JsonResource
{
    public function __construct(private readonly CatatanBaris $catatan)
    {
        parent::__construct($catatan);
    }

    /**
     * @return array{baris: int, keterangan: string, isi_asli: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'baris' => $this->catatan->baris,
            'keterangan' => $this->catatan->keterangan,
            'isi_asli' => $this->catatan->isiAsli,
        ];
    }
}
