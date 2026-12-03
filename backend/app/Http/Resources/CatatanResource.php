<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\CatatanBaris;
use App\Application\Cabang\Query\Halaman;
use Illuminate\Http\Request;

final class CatatanResource extends PaginatedResource
{
    /**
     * @param  Halaman<CatatanBaris>  $halaman
     */
    public function __construct(private readonly Halaman $halaman)
    {
        parent::__construct($halaman);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => CatatanBarisResource::collection($this->halaman->items),
            ...self::pagination($this->halaman),
        ];
    }
}
