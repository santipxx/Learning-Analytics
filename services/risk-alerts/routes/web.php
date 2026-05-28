<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'MS-04 Riesgo y Alertas',
    'api' => '/api/health',
]));
