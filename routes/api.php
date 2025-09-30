<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Controllers\v1\ShiftController;
use App\Http\Controllers\v1\ScheduleController;
use App\Http\Controllers\v1\HolidayController;
use App\Http\Controllers\v1\WorkSuspensionController;
use App\Http\Controllers\v1\TimeEntriesController;
use App\Http\Controllers\v1\OvertimeController;

// Route::get('/ping', fn () => response()->json(['message' => 'pong']));
// Route::get('/hello', function () {
//     return response()->json(['message' => 'Hello World']);
// });

Route::prefix('v1')->middleware([ApiKeyMiddleware::class])->group(function () {
    Route::apiResource('shifts', ShiftController::class);
    Route::apiResource('schedules', ScheduleController::class);
    Route::apiResource('holidays', HolidayController::class);
    Route::apiResource('work_suspension', WorkSuspensionController::class);
    
    Route::apiResource('time_entries', TimeEntriesController::class);
    Route::apiResource('work_from_home', TimeEntriesController::class);
    Route::apiResource('accomplishments_report', TimeEntriesController::class);

    Route::apiResource('overtime', OvertimeController::class);
});
