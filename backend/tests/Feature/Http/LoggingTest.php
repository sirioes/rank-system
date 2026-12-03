<?php

declare(strict_types=1);

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\getJson;

it('logs failed queries without their sql or bound values', function (): void {
    Route::get('api/v1/uji/query-gagal', fn () => DB::select('select * from tabel_tidak_ada where telp = ?', ['081200000001']));
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged): void {
        $logged[] = $event->message.' '.json_encode($event->context);
    });

    getJson('/api/v1/uji/query-gagal')->assertStatus(500)->assertJson(['code' => 'KESALAHAN_SERVER']);

    expect($logged)->toHaveCount(1)
        ->and($logged[0])->toStartWith('Query database gagal.')
        ->and(str_contains($logged[0], '081200000001'))->toBeFalse()
        ->and(str_contains($logged[0], 'tabel_tidak_ada'))->toBeFalse();
});
