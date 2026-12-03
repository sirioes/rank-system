<?php

declare(strict_types=1);

namespace App\Application\Export;

use App\Application\Exceptions\CabangTidakDitemukanException;
use App\Domain\Rekap\Export\RekapWorkbookBuilder;
use App\Domain\Rekap\Export\SpreadsheetWriter;

final class UnduhCabang
{
    public const string RANKING_SHEET = 'Ranking';

    public const string LOG_SHEET = 'Log';

    public function __construct(
        private readonly ExportQuery $query,
        private readonly SpreadsheetWriter $writer,
    ) {}

    public function handle(int $id, string $target): string
    {
        return $this->query->snapshot(function () use ($id, $target): string {
            $cabang = $this->query->cabang($id) ?? throw new CabangTidakDitemukanException;

            $builder = (new RekapWorkbookBuilder)
                ->addRanking(self::RANKING_SHEET, $this->query->ranking($id), $cabang->totalScaled);
            if ($cabang->catatan > 0) {
                $builder->addLog(self::LOG_SHEET, $this->query->catatan($id), false);
            }
            $this->writer->write($builder->build(), $target);

            return $cabang->nama;
        });
    }
}
