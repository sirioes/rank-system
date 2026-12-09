<?php

declare(strict_types=1);

use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware('web')->group(function (): void {
    Route::get('app/{path?}', SpaController::class)->where('path', '(?!assets(?:/|$)).*');
});
