<?php

declare(strict_types=1);

namespace Tests\Support;

use Symfony\Component\HttpFoundation\Response;

final class CookieAssertions
{
    public static function assertNone(Response $response): void
    {
        expect($response->headers->has('Set-Cookie'))->toBeFalse()
            ->and($response->headers->getCookies())->toBe([]);
    }
}
