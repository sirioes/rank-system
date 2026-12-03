<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireApplicationKey
{
    public static function ensureConfigured(): void
    {
        $key = config('app.key');
        if (! is_string($key) || $key === '') {
            throw new MissingAppKeyException;
        }
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        self::ensureConfigured();

        return $next($request);
    }
}
