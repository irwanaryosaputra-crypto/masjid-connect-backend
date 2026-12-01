<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Storage;

Route::get('/', [LoginController::class, 'showLogin']);

Route::post('/login', [LoginController::class, 'login'])
    ->name('login');

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');

Route::get('/download-donation-proof/{filename}', function ($filename) {
    $filename = basename($filename);
    $path = storage_path('app/public/donation-proofs/' . $filename);

    if (!file_exists($path)) {
        abort(404, 'File bukti tidak ditemukan.');
    }

    return response()->download($path);
});