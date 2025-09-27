<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\v1\ShiftController;
use App\Http\Controllers\v1\ScheduleController;

Route::get('/ping', fn () => response()->json(['message' => 'pong']));
Route::get('/hello', function () {
    return response()->json(['message' => 'Hello World']);
});

Route::prefix('v1')->middleware('api')->group(function () {
    Route::apiResource('shifts', ShiftController::class);
    Route::apiResource('schedules', ScheduleController::class);
});
