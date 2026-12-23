<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Halaman Tidak Ditemukan</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-6 text-slate-800">
    <div class="max-w-md rounded-xl border border-slate-200 bg-white p-8 text-center shadow-2xs">
        <p class="text-sm font-semibold tracking-wider text-slate-400 uppercase">Error 404</p>
        <h1 class="mt-2 text-xl font-semibold text-slate-900">Halaman atau Arsip Tidak Ditemukan</h1>
        <p class="mt-2 text-sm text-slate-500">
            Data yang Anda cari mungkin telah dihapus atau alamat URL yang dibuka tidak tersedia.
        </p>
        <a href="{{ url('/') }}"
           class="mt-6 inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Kembali ke Dashboard
        </a>
    </div>
</body>
</html>