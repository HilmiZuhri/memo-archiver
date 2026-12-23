<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\MemoExportController;
use App\Http\Controllers\MemoFileController;
use App\Http\Controllers\MemoReviewController;
use App\Http\Controllers\MemoUploadController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Upload, Ekstraksi, Duplicate Check & Export (wajib sebelum Route::resource('memos'))
    Route::get('/memos/upload', [MemoUploadController::class, 'create'])->name('memos.upload');
    Route::post('/memos/upload', [MemoUploadController::class, 'store'])->name('memos.upload.store');
    Route::get('/memos/check-duplicate', [MemoReviewController::class, 'checkDuplicate'])->name('memos.check-duplicate');
    Route::get('/memos/export/{format}', [MemoExportController::class, 'export'])
        ->whereIn('format', ['xlsx', 'csv'])
        ->name('memos.export');

    // Pipeline Review, Draft, Approval & Re-extract
    Route::get('/memos/{memo}/review', [MemoReviewController::class, 'show'])->name('memos.review');
    Route::patch('/memos/{memo}/review-draft', [MemoReviewController::class, 'saveDraft'])->name('memos.review.draft');
    Route::post('/memos/{memo}/approve', [MemoReviewController::class, 'approve'])->name('memos.approve');
    Route::post('/memos/{memo}/extract', [MemoUploadController::class, 'reextract'])->name('memos.extract');

    // Akses file PDF terproteksi autentikasi
    Route::get('/memos/{memo}/file/preview', [MemoFileController::class, 'preview'])->name('memos.file.preview');
    Route::get('/memos/{memo}/file/download', [MemoFileController::class, 'download'])->name('memos.file.download');

    Route::resource('memos', MemoController::class);

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Settings kolom ekspor spreadsheet
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings/export-columns', [SettingController::class, 'update'])->name('settings.export-columns.update');
    Route::post('/settings/export-columns/reset', [SettingController::class, 'reset'])->name('settings.export-columns.reset');
});