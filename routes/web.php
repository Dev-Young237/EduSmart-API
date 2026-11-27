<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'EduSmart AI API',
        'status'  => 'running',
        'version' => '1.0.0',
    ]);
});
