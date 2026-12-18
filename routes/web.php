<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\MemoFileController;
use App\Http\Controllers\MemoUploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Upload & Ekstraksi PDF (harus didefinisikan sebelum resource 'memos')
    Route::get('/memos/upload', [MemoUploadController::class, 'create'])->name('memos.upload');
    Route::post('/memos/upload', [MemoUploadController::class, 'store'])->name('memos.upload.store');
    Route::post('/memos/{memo}/extract', [MemoUploadController::class, 'reextract'])->name('memos.extract');

    // Akses file PDF terproteksi autentikasi
    Route::get('/memos/{memo}/file/preview', [MemoFileController::class, 'preview'])->name('memos.file.preview');
    Route::get('/memos/{memo}/file/download', [MemoFileController::class, 'download'])->name('memos.file.download');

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