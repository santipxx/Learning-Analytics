<?php

use App\Http\Controllers\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [TelemetryController::class, 'health']);
Route::post('/telemetry/events', [TelemetryController::class, 'ingest']);
Route::get('/telemetry/metrics', [TelemetryController::class, 'metrics']);
Route::get('/telemetry/students/{studentId}', [TelemetryController::class, 'student']);
Route::get('/telemetry/summary', [TelemetryController::class, 'summary']);
