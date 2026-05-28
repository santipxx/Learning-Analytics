<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'MS-01 Usuarios e Instituciones',
    'api' => '/api/health',
]));
