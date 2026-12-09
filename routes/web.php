<?php

use App\Http\Controllers\MediaWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Halaman Web Blade Katalog FlipPlay (Bab 5.2 Modul 5: same-origin, tanpa CORS)
Route::get('/media', [MediaWebController::class, 'index'])->name('web.media.index');
