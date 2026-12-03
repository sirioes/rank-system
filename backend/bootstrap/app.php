<?php

declare(strict_types=1);

use App\Application\Exceptions\ApplicationException;
use App\Http\Errors\ApiErrorRenderer;
use App\Http\Middleware\EnsureLocalOrigin;
use App\Http\Middleware\RequireApplicationKey;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Requests\BersihkanDataRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->remove(HandleCors::class);
        $middleware->trimStrings(except: [
            fn (Request $request): bool => $request->is(BersihkanDataRequest::PATH),
        ]);
        $middleware->prepend([SecurityHeaders::class, RequireApplicationKey::class, EnsureLocalOrigin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(ApplicationException::class);
        $exceptions->report(function (QueryException $exception): void {
            Log::error('Query database gagal.', ['sqlstate' => $exception->errorInfo[0] ?? null]);
        })->stop();

        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            if (! $request->is(ApiErrorRenderer::API_PATTERN) || $exception instanceof HttpResponseException) {
                return null;
            }

            return (new ApiErrorRenderer(config()->integer('rekap.max_upload_mb')))->render($exception)->toResponse();
        });
    })->create();
