<?php

declare(strict_types=1);

namespace App\Http\Documentation;

use App\Http\Controllers\Api\ExportController;
use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\RouteInfo;

final class DownloadResponseExtension extends OperationExtension
{
    private const string JSON = 'application/json';

    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && isset($response->content[ExportController::XLSX_MIME])) {
                unset($response->content[self::JSON]);
            }
        }
    }
}
