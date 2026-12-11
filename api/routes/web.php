<?php

use Illuminate\Support\Facades\Route;

// Frontend Nuxt (SPA hasil `nuxi generate`) ditaruh di public/spa.html saat deploy ke shared hosting.
// Semua path selain /api dan /up diarahkan ke SPA agar route Nuxt (mis. /status/demo) bisa dibuka langsung.
Route::get('/{path?}', function () {
    $spa = public_path('spa.html');

    return is_file($spa)
        ? response()->file($spa, ['Cache-Control' => 'no-cache'])
        : view('welcome');
})->where('path', '^(?!api(/|$)|up$).*');
