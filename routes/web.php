<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/app/'));

Route::get('/app/{path?}', function (string $path = '') {
    $file = public_path('app/' . $path);

    if ($path !== '' && is_file($file)) {
        return response()->file($file);
    }

    return response()->file(public_path('app/index.html'));
})->where('path', '.*');