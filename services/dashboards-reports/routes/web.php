<?php

use App\Http\Controllers\DashboardUiController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalController::class, 'loginForm']);
Route::get('/login', [PortalController::class, 'loginForm'])->name('login');
Route::post('/login', [PortalController::class, 'login']);
Route::post('/logout', [PortalController::class, 'logout']);
Route::get('/teacher', [PortalController::class, 'teacher']);
Route::get('/dashboard', [PortalController::class, 'teacher']);
Route::get('/student', [PortalController::class, 'student']);
Route::get('/preview/dashboard', [DashboardUiController::class, 'index']);
