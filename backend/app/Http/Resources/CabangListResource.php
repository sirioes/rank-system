<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\RingkasanCabang;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CabangListResource extends JsonResource
{
    /**
     * @param  list<RingkasanCabang>  $cabang
     */
    public function __construct(private readonly array $cabang)
    {
        parent::__construct($cabang);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => CabangResource::collection($this->cabang),
        ];
    }
}
