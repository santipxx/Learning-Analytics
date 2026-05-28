<?php

use App\Http\Controllers\AcademicIdentityController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [AcademicIdentityController::class, 'health']);

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
});

Route::get('/catalog', [AcademicIdentityController::class, 'catalog']);
Route::post('/demo/seed', [AcademicIdentityController::class, 'seedDemo']);

Route::get('/institutions', [AcademicIdentityController::class, 'institutions']);
Route::post('/institutions', [AcademicIdentityController::class, 'storeInstitution']);
Route::post('/programs', [AcademicIdentityController::class, 'storeProgram']);
Route::post('/courses', [AcademicIdentityController::class, 'storeCourse']);
Route::get('/students', [AcademicIdentityController::class, 'students']);
Route::post('/students', [AcademicIdentityController::class, 'storeStudent']);
Route::post('/enrollments', [AcademicIdentityController::class, 'enroll']);
