<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

Route::fallback(function (Request $request) {
    if ($request->is('api/*') || ! $request->isMethod('GET')) {
        abort(404);
    }

    $base = rtrim(getenv('FRONTEND_URL') ?: '', '/');
    if ($base === '') {
        return response('FRONTEND_URL belum diatur', 500);
    }

    $res = Http::timeout(20)->get($base . '/' . ltrim($request->path(), '/'));

    return response($res->body(), $res->status())
        ->header('Content-Type', $res->header('Content-Type') ?: 'text/html');
});