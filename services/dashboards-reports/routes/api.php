<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardUiController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [DashboardController::class, 'health']);
Route::post('/dashboard/snapshots', [DashboardController::class, 'storeSnapshot']);
Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
Route::get('/dashboard/students/{studentId}', [DashboardController::class, 'student']);
Route::get('/reports/risk', [DashboardController::class, 'report']);
Route::get('/reports/risk.csv', [DashboardController::class, 'reportCsv']);
Route::get('/frontend/services-health', [DashboardUiController::class, 'servicesHealth']);
Route::post('/frontend/events', [DashboardUiController::class, 'simulateEvent']);
