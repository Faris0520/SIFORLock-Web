<?php

use App\Http\Controllers\AccessLogController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CardEnrollmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DoorController;
use App\Http\Controllers\DoorLockModeController;
use App\Http\Controllers\DoorOpenController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('doors', DoorController::class)->except(['show', 'destroy']);
    Route::post('doors/{door}/open', DoorOpenController::class)->middleware('throttle:10,1')->name('doors.open');
    Route::post('doors/{door}/lock-mode', DoorLockModeController::class)->middleware('throttle:10,1')->name('doors.lock-mode');
    Route::post('cards/enroll', [CardEnrollmentController::class, 'start'])->name('cards.enroll.start');
    Route::get('cards/enroll/status', [CardEnrollmentController::class, 'status'])->name('cards.enroll.status');
    Route::delete('cards/enroll', [CardEnrollmentController::class, 'cancel'])->name('cards.enroll.cancel');
    Route::resource('cards', CardController::class)->except(['show']);
    Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('devices/status', [DeviceController::class, 'status'])->name('devices.status');
    Route::post('devices/{door}/sync', [DeviceController::class, 'sync'])->name('devices.sync');
    Route::get('logs', [AccessLogController::class, 'index'])->name('logs.index');
});
