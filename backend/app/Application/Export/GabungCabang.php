<?php

declare(strict_types=1);

namespace App\Application\Export;

use App\Application\Exceptions\BelumAdaCabangException;
use App\Domain\Rekap\Export\RekapWorkbookBuilder;
use App\Domain\Rekap\Export\SpreadsheetWriter;

final class GabungCabang
{
    public const string GABUNGAN_SHEET = 'Gabungan';

    public function __construct(
        private readonly ExportQuery $query,
        private readonly SpreadsheetWriter $writer,
    ) {}

    public function handle(string $target): void
    {
        $this->query->snapshot(function () use ($target): void {
            $cabang = $this->query->cabangByUploadOrder();
            if ($cabang === []) {
                throw new BelumAdaCabangException;
            }

            $totals = array_map(static fn (CabangEkspor $item): int => $item->totalScaled, $cabang);
            $builder = (new RekapWorkbookBuilder)->addRanking(
                self::GABUNGAN_SHEET,
                $this->query->gabungan(array_map(static fn (CabangEkspor $item): int => $item->id, $cabang)),
                array_sum($totals),
                array_map(static fn (CabangEkspor $item): string => $item->nama, $cabang),
                $totals,
            );

            foreach ($cabang as $item) {
                $builder->addRanking($item->nama, $this->query->ranking($item->id), $item->totalScaled);
            }

            if (array_sum(array_map(static fn (CabangEkspor $item): int => $item->catatan, $cabang)) > 0) {
                $builder->addLog(UnduhCabang::LOG_SHEET, $this->query->catatan(null), true);
            }

            $this->writer->write($builder->build(), $target);
        });
    }
}
