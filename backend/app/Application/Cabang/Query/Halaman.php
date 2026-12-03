<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

/**
 * @template-covariant T
 */
final readonly class Halaman
{
    /**
     * @param  list<T>  $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $pageSize,
        public int $totalItems,
    ) {}
}
