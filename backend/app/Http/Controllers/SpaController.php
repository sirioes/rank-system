<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

final class SpaController
{
    public const string INDEX = 'app/index.html';

    public const string BUILD_MISSING = "Antarmuka belum dibangun. Jalankan npm run build di folder frontend, lalu muat ulang halaman ini.\n";

    public function __invoke(): Response
    {
        $html = $this->readIndex();
        if ($html === null) {
            return new Response(self::BUILD_MISSING, Response::HTTP_SERVICE_UNAVAILABLE, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        return new Response($html, Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function readIndex(): ?string
    {
        $path = public_path(self::INDEX);
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $html = file_get_contents($path);

        return $html === false ? null : $html;
    }
}
