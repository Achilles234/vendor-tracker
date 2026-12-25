<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\VendorRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VendorRequestController::class, 'executiveIndex'])->name('tracker.executive');

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('tracker.login');
Route::post('/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('tracker.login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('tracker.logout');

Route::middleware('tracker.admin')->group(function () {
    Route::get('/admin', [VendorRequestController::class, 'adminIndex'])->name('tracker.admin');
    Route::post('/requests', [VendorRequestController::class, 'store'])->name('tracker.requests.store');
    Route::post('/requests/{vendorRequest}/timelines', [VendorRequestController::class, 'addTimeline'])
        ->name('tracker.timelines.store');
    Route::patch('/admin/requests/{vendorRequest}/schedule', [VendorRequestController::class, 'updateSchedule'])
        ->name('tracker.requests.schedule');
    Route::post('/admin/requests/{vendorRequest}/done', [VendorRequestController::class, 'markDone'])
        ->name('tracker.requests.done');
    Route::post('/admin/requests/{vendorRequest}/quick-status', [VendorRequestController::class, 'quickStatus'])
        ->name('tracker.requests.quick-status');
});