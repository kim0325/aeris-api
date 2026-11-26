<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\MetricController;
use App\Http\Controllers\TelemetryController;

// Rutas Públicas de Acceso
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Ruta Pública de Ingesta IoT para Nodos ESP32 Aeris
Route::post('/iot/telemetry', [TelemetryController::class, 'store']);

// Rutas Protegidas por Token de Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Sesión y Perfil
    Route::get('/user/profile', [AuthController::class, 'profile']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Módulo de Monitoreo Residencial e IoT
    Route::prefix('monitoring')->group(function () {
        // Lugares / Residencias
        Route::get('/locations', [LocationController::class, 'index']);
        Route::post('/locations', [LocationController::class, 'store']);
        Route::delete('/locations/{id}', [LocationController::class, 'destroy']);

        // Espacios / Habitaciones y Vinculación de Nodos ESP32
        Route::get('/spaces', [SpaceController::class, 'index']);
        Route::post('/spaces', [SpaceController::class, 'store']);
        Route::put('/spaces/{id}', [SpaceController::class, 'update']);
        Route::delete('/spaces/{id}', [SpaceController::class, 'destroy']);
        Route::get('/spaces/{id}/history', [SpaceController::class, 'history']);

        // Alertas y Métricas FSM
        Route::get('/alerts', [AlertController::class, 'index']);
        Route::patch('/alerts/{id}/resolve', [AlertController::class, 'resolve']);
        Route::get('/metrics/fsm', [MetricController::class, 'fsmSummary']);
    });
});