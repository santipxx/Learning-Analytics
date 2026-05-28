<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'MS-02 Captura e Integracion LMS',
    'api' => '/api/health',
]));
