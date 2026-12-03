<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Errors\ForeignOriginException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureLocalOrigin
{
    private const string CROSS_SITE = 'cross-site';

    private const array DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isTrusted($request)) {
            throw new ForeignOriginException;
        }

        return $next($request);
    }

    private function isTrusted(Request $request): bool
    {
        $expected = $this->origin(config()->string('app.url'));
        if ($expected === null || strcasecmp($request->getSchemeAndHttpHost(), $expected) !== 0) {
            return false;
        }
        if ($request->isMethodSafe()) {
            return true;
        }
        if ($request->headers->get('Sec-Fetch-Site') === self::CROSS_SITE) {
            return false;
        }

        $origin = $request->headers->get('Origin');

        return $origin === null || strcasecmp((string) $this->origin($origin), $expected) === 0;
    }

    private function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? null;
        $isDefaultPort = $port === null || $port === (self::DEFAULT_PORTS[$scheme] ?? null);

        return $scheme.'://'.$parts['host'].($isDefaultPort ? '' : ':'.$port);
    }
}
