<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'MS-03 Telemetria Academica',
    'api' => '/api/health',
]));
