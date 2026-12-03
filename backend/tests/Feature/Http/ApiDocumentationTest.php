<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('serves the openapi document only in the local environment', function (string $environment, int $status): void {
    app()->detectEnvironment(fn (): string => $environment);

    get('/docs/api.json')->assertStatus($status);
})->with([
    'lokal' => ['local', 200],
    'testing' => ['testing', 403],
    'produksi' => ['production', 403],
]);

it('documents every endpoint with the api error format', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $document = get('/docs/api.json')->assertOk();
    $notFound = (array) $document->json('components.responses.CabangTidakDitemukanException');

    expect(array_keys((array) $document->json('paths')))->toEqualCanonicalizing([
        '/dashboard/summary',
        '/admin/bersihkan-data',
        '/cabang/{id}/export.xlsx',
        '/gabungan/export.xlsx',
        '/cabang',
        '/cabang/{id}',
        '/cabang/{id}/ranking',
        '/cabang/{id}/catatan',
    ])->and($document->json('servers.0.url'))->toEndWith('/api/v1')
        ->and(data_get($notFound, 'content.application/json.schema.required'))->toBe(['detail', 'code']);
});

it('documents exports as binary excel files', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $document = get('/docs/api.json')->assertOk()->json();
    $content = (array) data_get($document, ['paths', '/gabungan/export.xlsx', 'get', 'responses', '200', 'content']);
    $xlsx = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    expect(array_keys($content))->toBe([$xlsx])
        ->and(data_get($content, [$xlsx, 'schema', 'format']))->toBe('binary');
});
