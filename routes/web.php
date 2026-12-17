<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.placeholder', [
        'title' => 'Dashboard',
        'subtitle' => 'Ringkasan aktivitas dan statistik pengarsipan memo',
    ]);
})->name('dashboard');

Route::get('/memos/upload', function () {
    return view('pages.placeholder', [
        'title' => 'Upload Memo',
        'subtitle' => 'Unggah dokumen PDF untuk ekstraksi metadata otomatis',
    ]);
})->name('memos.upload');

Route::get('/memos', function () {
    return view('pages.placeholder', [
        'title' => 'Memo Archives',
        'subtitle' => 'Daftar seluruh arsip memo perusahaan',
    ]);
})->name('memos.index');

Route::get('/activity-logs', function () {
    return view('pages.placeholder', [
        'title' => 'Activity Logs',
        'subtitle' => 'Riwayat aktivitas pengelolaan dokumen memo',
    ]);
})->name('activity-logs.index');

Route::get('/settings', function () {
    return view('pages.placeholder', [
        'title' => 'Settings',
        'subtitle' => 'Pengaturan format kolom ekspor dan preferensi sistem',
    ]);
})->name('settings.index');