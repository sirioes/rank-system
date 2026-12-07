<?php

declare(strict_types=1);

namespace App\Application\Cabang;

use App\Application\Exceptions\CabangSudahAdaException;
use App\Application\Exceptions\FileBukanXlsxException;
use App\Application\Exceptions\FileTerlaluBesarException;
use App\Application\Exceptions\HeaderTidakDitemukanException;
use App\Application\Exceptions\NamaCabangTidakValidException;
use App\Application\Exceptions\TerlaluBanyakBarisException;
use App\Application\Exceptions\TidakAdaBarisValidException;
use App\Domain\Rekap\Reading\LogItem;
use App\Domain\Rekap\Reading\ParsedRow;
use App\Domain\Rekap\Reading\SpreadsheetUnreadableException;
use App\Domain\Rekap\Reading\WorkbookParser;

final class UnggahCabang
{
    public const int MAX_NAMA_LENGTH = 255;

    private const string XLSX_EXTENSION = 'xlsx';

    private const int BATCH_SIZE = 5000;

    private const string HASH_ALGORITHM = 'sha256';

    public function __construct(
        private readonly SpreadsheetInspector $inspector,
        private readonly WorkbookParser $parser,
        private readonly CabangRepository $repository,
        private readonly UploadLimits $limits,
    ) {}

    public function handle(UnggahCabangCommand $command): CabangTerunggah
    {
        $this->guardFile($command);

        $nama = $this->namaCabang($command);
        $existingId = $this->repository->idByNama($nama);
        if ($existingId !== null && ! $command->timpa) {
            throw new CabangSudahAdaException($nama);
        }

        $sha256 = hash_file(self::HASH_ALGORITHM, $command->path);
        if ($sha256 === false) {
            throw new FileBukanXlsxException;
        }
        $duplicateOf = $this->repository->namaBySha256($sha256, $existingId);

        $id = $this->repository->transaction(function () use ($command, $nama, $sha256, $existingId): int {
            if ($existingId !== null) {
                $this->repository->delete($existingId);
            }
            $id = $this->repository->create($nama, $command->filename, $sha256);
            $this->store($id, $command->path);

            return $id;
        });

        return new CabangTerunggah($id, $duplicateOf === null ? null : "File ini sama dengan file cabang '{$duplicateOf}'.");
    }

    private function guardFile(UnggahCabangCommand $command): void
    {
        if (strtolower(pathinfo($command->filename, PATHINFO_EXTENSION)) !== self::XLSX_EXTENSION) {
            throw new FileBukanXlsxException;
        }
        $size = filesize($command->path);
        if ($size === false) {
            throw new FileBukanXlsxException;
        }
        if ($size > $this->limits->maxUploadBytes()) {
            throw FileTerlaluBesarException::upload($this->limits->maxUploadMegabytes);
        }
        if (! $this->inspector->fitsUncompressed($command->path, $this->limits->maxUncompressedBytes())) {
            throw FileTerlaluBesarException::uncompressed($this->limits->maxUncompressedMegabytes);
        }
    }

    private function namaCabang(UnggahCabangCommand $command): string
    {
        $nama = trim((string) $command->nama);
        if ($nama === '') {
            $nama = trim(pathinfo($command->filename, PATHINFO_FILENAME));
        }
        if ($nama === '' || mb_strlen($nama) > self::MAX_NAMA_LENGTH) {
            throw new NamaCabangTidakValidException(self::MAX_NAMA_LENGTH);
        }

        return $nama;
    }

    private function store(int $cabangId, string $path): void
    {
        $rows = [];
        $logs = [];
        $rowsOk = 0;
        $rowsSkipped = 0;
        $items = $this->parser->rows($path);

        try {
            foreach ($items as $item) {
                if ($item instanceof ParsedRow) {
                    $rowsOk++;
                    $rows[] = $item;
                } else {
                    $rowsSkipped += $item->dilewati ? 1 : 0;
                    $logs[] = $item;
                }
                if ($rowsOk + $rowsSkipped > $this->limits->maxRows) {
                    throw new TerlaluBanyakBarisException($this->limits->maxRows);
                }

                $this->flushFull($cabangId, $rows, $logs);
            }
            $headerFound = $items->getReturn();
        } catch (SpreadsheetUnreadableException) {
            throw new FileBukanXlsxException;
        }

        $this->flush($cabangId, $rows, $logs);

        if (! $headerFound) {
            throw new HeaderTidakDitemukanException;
        }
        if ($rowsOk === 0) {
            throw new TidakAdaBarisValidException;
        }

        $this->repository->updateCounts($cabangId, $rowsOk, $rowsSkipped);
    }

    /**
     * @param  list<ParsedRow>  $rows
     * @param  list<LogItem>  $logs
     */
    private function flushFull(int $cabangId, array &$rows, array &$logs): void
    {
        if (count($rows) >= self::BATCH_SIZE || count($logs) >= self::BATCH_SIZE) {
            $this->flush($cabangId, $rows, $logs);
        }
    }

    /**
     * @param  list<ParsedRow>  $rows
     * @param  list<LogItem>  $logs
     */
    private function flush(int $cabangId, array &$rows, array &$logs): void
    {
        if ($rows !== []) {
            $this->repository->addTransaksi($cabangId, $rows);
            $rows = [];
        }
        if ($logs !== []) {
            $this->repository->addCatatan($cabangId, $logs);
            $logs = [];
        }
    }
}
