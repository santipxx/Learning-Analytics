<?php

use App\Http\Controllers\RiskController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [RiskController::class, 'health']);
Route::get('/risk/model', [RiskController::class, 'model']);
Route::post('/risk/evaluate', [RiskController::class, 'evaluate']);
Route::get('/risk/predictions', [RiskController::class, 'predictions']);
Route::get('/alerts', [RiskController::class, 'alerts']);
Route::patch('/alerts/{alert}/resolve', [RiskController::class, 'resolve']);
