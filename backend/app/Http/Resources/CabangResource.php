<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\RingkasanCabang;
use App\Domain\Rekap\Ranking\Nominal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CabangResource extends JsonResource
{
    public const string UTC_FORMAT = 'Y-m-d\TH:i:s\Z';

    public function __construct(private readonly RingkasanCabang $cabang)
    {
        parent::__construct($cabang);
    }

    /**
     * @return array<string, int|float|string>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->cabang->id,
            'nama' => $this->cabang->nama,
            'filename' => $this->cabang->filename,
            'uploaded_at' => $this->cabang->uploadedAt->format(self::UTC_FORMAT),
            'guide' => $this->cabang->guide,
            'total_belanja' => Nominal::fromScaled($this->cabang->totalScaled),
            'catatan' => $this->cabang->catatan,
        ];
    }
}
