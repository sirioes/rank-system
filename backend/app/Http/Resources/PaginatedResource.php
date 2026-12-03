<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Cabang\Query\Halaman;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class PaginatedResource extends JsonResource
{
    /**
     * @param  Halaman<object>  $halaman
     * @return array{page: int, page_size: int, total_items: int}
     */
    protected static function pagination(Halaman $halaman): array
    {
        return ['page' => $halaman->page, 'page_size' => $halaman->pageSize, 'total_items' => $halaman->totalItems];
    }
}
