<?php

declare(strict_types=1);

namespace App\Application\Cabang\Query;

interface CabangQuery
{
    /**
     * @return list<RingkasanCabang>
     */
    public function daftar(): array;

    public function detail(int $id): ?DetailCabang;

    public function exists(int $id): bool;

    /**
     * @return Halaman<CatatanBaris>
     */
    public function catatan(int $id, int $page, int $pageSize): Halaman;

    public function ringkasanDashboard(): RingkasanDashboard;
}
