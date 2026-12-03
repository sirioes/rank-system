<?php

declare(strict_types=1);

use App\Application\Exceptions\CabangSudahAdaException;
use App\Infrastructure\Persistence\EloquentCabangRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('turns a concurrent duplicate name into a conflict', function (): void {
    $repository = new EloquentCabangRepository;
    $repository->create('Cabang Contoh', 'a.xlsx', 'sha-a');

    expect(fn () => $repository->create('CABANG contoh', 'b.xlsx', 'sha-b'))
        ->toThrow(CabangSudahAdaException::class, "Cabang 'CABANG contoh' sudah ada.");
});
