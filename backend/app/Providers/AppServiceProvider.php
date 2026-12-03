<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Rekap\Reading\SpreadsheetSource;
use App\Http\Middleware\RequireApplicationKey;
use App\Infrastructure\Spreadsheet\OpenSpoutSource;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    private const string SERVE_COMMAND = 'serve';

    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SpreadsheetSource::class => OpenSpoutSource::class,
    ];

    public function boot(): void
    {
        if ($this->app->runningConsoleCommand(self::SERVE_COMMAND)) {
            RequireApplicationKey::ensureConfigured();
        }
    }
}
