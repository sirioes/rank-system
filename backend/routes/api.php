<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CabangController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard/summary', [DashboardController::class, 'summary']);

Route::post('admin/bersihkan-data', [AdminController::class, 'bersihkanData']);

Route::pattern('id', '[0-9]{1,18}');

Route::controller(CabangController::class)->prefix('cabang')->group(function (): void {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('{id}', 'show');
    Route::delete('{id}', 'destroy');
    Route::get('{id}/ranking', 'ranking');
    Route::get('{id}/catatan', 'catatan');
});

Route::get('cabang/{id}/export.xlsx', [ExportController::class, 'cabang']);
Route::get('gabungan/export.xlsx', [ExportController::class, 'gabungan']);
