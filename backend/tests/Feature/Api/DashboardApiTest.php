<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UploadFiles;

use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

afterEach(function (): void {
    UploadFiles::cleanUp();
});

it('summarizes an empty database', function (): void {
    getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertExactJson(['cabang_terunggah' => 0, 'guide_unik' => 0, 'total_belanja' => 0, 'perlu_dicek' => 0]);
});

it('summarizes every cabang together', function (): void {
    post('/api/v1/cabang', ['nama' => 'Cabang A', 'file' => UploadFiles::xlsx([
        ['telp', 'total'],
        ['081200000001', 100000],
        ['081200000002', 200000],
        ['0812', 5000],
    ])], ['Accept' => 'application/json'])->assertCreated();
    post('/api/v1/cabang', ['nama' => 'Cabang B', 'file' => UploadFiles::xlsx([
        ['telp', 'total'],
        ['081200000002', 300000],
        ['081200000003', 1.5],
    ])], ['Accept' => 'application/json'])->assertCreated();

    getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertExactJson(['cabang_terunggah' => 2, 'guide_unik' => 3, 'total_belanja' => 601500, 'perlu_dicek' => 2]);
});
