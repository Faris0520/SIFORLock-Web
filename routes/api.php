<?php

use App\Http\Controllers\Api\DoorEnrollController;
use App\Http\Controllers\Api\DoorHeartbeatController;
use App\Http\Controllers\Api\DoorLogController;
use App\Http\Controllers\Api\DoorSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('doors/{door:slug}/sync', DoorSyncController::class);
    Route::post('doors/{door:slug}/heartbeat', DoorHeartbeatController::class);
    Route::post('doors/{door:slug}/logs', DoorLogController::class);
    Route::get('doors/{door:slug}/enroll', [DoorEnrollController::class, 'show']);
    Route::post('doors/{door:slug}/enroll', [DoorEnrollController::class, 'store']);
});
