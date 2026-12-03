<?php

declare(strict_types=1);

namespace App\Application\Cabang;

use App\Application\Exceptions\CabangTidakDitemukanException;

final class HapusCabang
{
    public function __construct(private readonly CabangRepository $repository) {}

    public function handle(int $id): void
    {
        if (! $this->repository->delete($id)) {
            throw new CabangTidakDitemukanException;
        }
    }
}
