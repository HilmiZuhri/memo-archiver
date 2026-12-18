<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Placeholder Upload Memo (akan diimplementasikan pada Tahap 4)
    Route::get('/memos/upload', function () {
        return view('pages.placeholder', [
            'title' => 'Upload Memo',
            'subtitle' => 'Fitur upload PDF dan ekstraksi teks akan diimplementasikan pada Tahap 4',
        ]);
    })->name('memos.upload');

    Route::resource('memos', MemoController::class);

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Placeholder Settings (akan dilengkapi pada Tahap 7)
    Route::get('/settings', function () {
        return view('pages.placeholder', [
            'title' => 'Settings',
            'subtitle' => 'Pengaturan kolom ekspor spreadsheet akan diimplementasikan pada Tahap 7',
        ]);
    })->name('settings.index');
});