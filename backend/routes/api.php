<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BarangayController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DataController;
use App\Http\Controllers\Api\V1\ForecastController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\MeasurementController;
use App\Http\Controllers\Api\V1\RecordController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('barangays', [BarangayController::class, 'index']);

        Route::get('dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('dashboard/barangays', [DashboardController::class, 'barangays']);
        Route::get('dashboard/model', [DashboardController::class, 'model']);
        Route::post('forecast/run', [ForecastController::class, 'run']);

        Route::get('records', [RecordController::class, 'index']);
        Route::get('records/export', [RecordController::class, 'export']);
        Route::post('records/bulk-update', [RecordController::class, 'bulkUpdate']);
        Route::post('records/bulk-delete', [RecordController::class, 'bulkDelete']);
        Route::put('records/{measurement}', [RecordController::class, 'update']);
        Route::post('measurements', [MeasurementController::class, 'store']);
        Route::post('data/reset', [DataController::class, 'reset'])->middleware('throttle:3,1');

        Route::get('imports', [ImportController::class, 'index']);
        Route::post('imports', [ImportController::class, 'store']);
        Route::get('imports/{batch}', [ImportController::class, 'show']);
        Route::delete('imports/{batch}', [ImportController::class, 'destroy']);
        Route::get('imports/{batch}/errors', [ImportController::class, 'errors']);
    });
});
