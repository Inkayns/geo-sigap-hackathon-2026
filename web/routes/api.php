<?php

use App\Http\Controllers\Api\AlertSignalController;
use App\Http\Controllers\Api\BroadcastController;
use App\Http\Controllers\Api\CitizenController;
use App\Http\Controllers\Api\ConfirmationController;
use App\Http\Controllers\Api\MagmaController;
use App\Http\Controllers\Api\MobileAdminAuthController;
use App\Http\Controllers\Api\SarBeaconController;
use App\Http\Controllers\Api\SecurityVaultController;
use Illuminate\Support\Facades\Route;

// Clean RESTful Laravel API routes + backward-compatible .php aliases for Android APK
foreach (['/data', '/data.php'] as $path) {
    Route::get($path, [MagmaController::class, 'data']);
}

foreach (['/magma-hub', '/magma_hub.php'] as $path) {
    Route::get($path, [MagmaController::class, 'hub']);
}

foreach (['/evacuation', '/evacuation.php'] as $path) {
    Route::match(['get', 'post'], $path, [MagmaController::class, 'evacuation']);
}

foreach (['/population-zones', '/population_zones.php'] as $path) {
    Route::get($path, [MagmaController::class, 'populationZones']);
}

foreach (['/citizens', '/citizens.php'] as $path) {
    Route::get($path, [CitizenController::class, 'index']);
    Route::post($path, [CitizenController::class, 'handlePost']);
}

foreach (['/broadcast-citizens', '/broadcast_citizens.php'] as $path) {
    Route::get($path, [BroadcastController::class, 'logs']);
    Route::post($path, [BroadcastController::class, 'broadcast']);
}

foreach (['/alert-signal', '/alert_signal.php'] as $path) {
    Route::get($path, [AlertSignalController::class, 'show']);
    Route::post($path, [AlertSignalController::class, 'handlePost']);
}

foreach (['/sar-beacon', '/sar_beacon.php'] as $path) {
    Route::get($path, [SarBeaconController::class, 'index']);
    Route::post($path, [SarBeaconController::class, 'store']);
}

foreach (['/confirm-status', '/confirm_status.php'] as $path) {
    Route::get($path, [ConfirmationController::class, 'index']);
    Route::post($path, [ConfirmationController::class, 'store']);
}

foreach (['/security-audit', '/security_audit.php'] as $path) {
    Route::get($path, [SecurityVaultController::class, 'audit']);
    Route::post($path, [SecurityVaultController::class, 'handlePost']);
}

foreach (['/admin-login', '/admin_login.php'] as $path) {
    Route::post($path, [MobileAdminAuthController::class, 'login']);
}
