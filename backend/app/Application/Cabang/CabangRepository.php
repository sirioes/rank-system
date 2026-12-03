<?php

declare(strict_types=1);

namespace App\Application\Cabang;

use App\Domain\Rekap\Reading\LogItem;
use App\Domain\Rekap\Reading\ParsedRow;
use Closure;

interface CabangRepository
{
    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    public function transaction(Closure $operation): mixed;

    public function idByNama(string $nama): ?int;

    public function namaBySha256(string $sha256, ?int $exceptId): ?string;

    public function create(string $nama, string $filename, string $sha256): int;

    public function delete(int $id): bool;

    /**
     * @param  list<ParsedRow>  $rows
     */
    public function addTransaksi(int $cabangId, array $rows): void;

    /**
     * @param  list<LogItem>  $items
     */
    public function addCatatan(int $cabangId, array $items): void;

    public function updateCounts(int $cabangId, int $rowsOk, int $rowsSkipped): void;
}
