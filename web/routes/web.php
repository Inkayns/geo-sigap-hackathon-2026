<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPanelController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/download-apk', [DashboardController::class, 'downloadApk'])->name('apk.download');
Route::get('/downloads/GEO-SIGAP.apk', [DashboardController::class, 'downloadApk']);
Route::get('/downloads/GEO-SIGAP-AI-Mobile.apk', [DashboardController::class, 'downloadApk']);

// Autentikasi & Portal Administrator Penuh
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware('admin.auth')->prefix('admin')->group(function () {
    Route::get('/', [AdminPanelController::class, 'index'])->name('admin.panel');
    Route::get('/export/{type}', [AdminPanelController::class, 'exportCsv'])->name('admin.export');

    Route::prefix('api')->group(function () {
        Route::get('/overview', [AdminPanelController::class, 'overview']);
        Route::get('/api-logs', [AdminPanelController::class, 'apiLogs']);
        Route::delete('/api-logs', [AdminPanelController::class, 'clearApiLogs']);

        Route::get('/victims', [AdminPanelController::class, 'victimsIndex']);
        Route::post('/victims', [AdminPanelController::class, 'victimsStore']);
        Route::put('/victims/{id}', [AdminPanelController::class, 'victimsUpdate']);
        Route::delete('/victims/{id}', [AdminPanelController::class, 'victimsDestroy']);

        Route::get('/users', [AdminPanelController::class, 'usersIndex']);
        Route::post('/users', [AdminPanelController::class, 'usersStore']);
        Route::put('/users/{id}', [AdminPanelController::class, 'usersUpdate']);
        Route::delete('/users/{id}', [AdminPanelController::class, 'usersDestroy']);

        Route::get('/broadcast-logs', [AdminPanelController::class, 'broadcastLogs']);
        Route::put('/sar/{id}', [AdminPanelController::class, 'sarUpdateStatus']);
        Route::delete('/sar/{id}', [AdminPanelController::class, 'sarDestroy']);
    });
});
