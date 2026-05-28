<?php

use App\Http\Controllers\EventCaptureController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [EventCaptureController::class, 'health']);
Route::get('/events', [EventCaptureController::class, 'index']);
Route::post('/events', [EventCaptureController::class, 'store']);
Route::post('/events/replay-pending', [EventCaptureController::class, 'replay']);
