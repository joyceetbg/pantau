<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\StatusPageController;
use App\Http\Middleware\BlockDemoWrites;
use Illuminate\Support\Facades\Route;

// Publik
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/status/{user:username}', StatusPageController::class)->middleware('throttle:60,1');

// Dipanggil GitHub Actions sebagai pengganti cron (hosting gratis).
Route::post('/cron/run', CronController::class)->middleware('throttle:6,1');

// Perlu token
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('monitors', MonitorController::class)->middleware(BlockDemoWrites::class);
    Route::post('/monitors/{monitor}/check', [MonitorController::class, 'check'])->middleware('throttle:10,1');
    Route::get('/monitors/{monitor}/checks', [MonitorController::class, 'checks']);
    Route::get('/monitors/{monitor}/incidents', [MonitorController::class, 'incidents']);
});
