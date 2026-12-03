<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\getJson;

afterEach(function (): void {
    Artisan::call('up');
});

it('reports maintenance mode as unavailable instead of a server error', function (): void {
    Artisan::call('down');

    getJson('/api/v1/tidak-ada')
        ->assertServiceUnavailable()
        ->assertExactJson(['detail' => 'Layanan sedang tidak tersedia.', 'code' => 'LAYANAN_TIDAK_TERSEDIA']);
});
