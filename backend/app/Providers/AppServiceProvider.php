<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Admin\DataPurger;
use App\Application\Cabang\CabangRepository;
use App\Application\Cabang\Query\CabangQuery;
use App\Application\Cabang\Query\RankingQuery;
use App\Application\Cabang\SpreadsheetInspector;
use App\Application\Cabang\UploadLimits;
use App\Application\Export\ExportQuery;
use App\Domain\Rekap\Export\SpreadsheetWriter;
use App\Domain\Rekap\Reading\SpreadsheetSource;
use App\Http\Middleware\RequireApplicationKey;
use App\Infrastructure\Persistence\EloquentCabangRepository;
use App\Infrastructure\Persistence\SqlCabangQuery;
use App\Infrastructure\Persistence\SqlDataPurger;
use App\Infrastructure\Persistence\SqlExportQuery;
use App\Infrastructure\Persistence\SqlRankingQuery;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use App\Infrastructure\Spreadsheet\OpenSpoutWriter;
use App\Infrastructure\Spreadsheet\ZipSpreadsheetInspector;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    private const string SERVE_COMMAND = 'serve';

    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SpreadsheetSource::class => OpenSpoutSource::class,
        SpreadsheetInspector::class => ZipSpreadsheetInspector::class,
        CabangRepository::class => EloquentCabangRepository::class,
        CabangQuery::class => SqlCabangQuery::class,
        RankingQuery::class => SqlRankingQuery::class,
        DataPurger::class => SqlDataPurger::class,
        ExportQuery::class => SqlExportQuery::class,
        SpreadsheetWriter::class => OpenSpoutWriter::class,
    ];

    public function register(): void
    {
        $this->app->bind(UploadLimits::class, static fn (): UploadLimits => new UploadLimits(
            config()->integer('rekap.max_upload_mb'),
            config()->integer('rekap.max_uncompressed_mb'),
            config()->integer('rekap.max_rows'),
        ));
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        if ($this->app->runningConsoleCommand(self::SERVE_COMMAND)) {
            RequireApplicationKey::ensureConfigured();
        }
    }
}
