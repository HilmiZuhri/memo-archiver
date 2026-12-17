@extends('layouts.app')

@section('title', $title)
@section('page-title', $title)
@section('page-subtitle', $subtitle)

@section('content')
    <x-ui.alert type="info" title="Tahap 2 — Project Setup Berhasil">
        Layout utama, Tailwind CSS, Vite, dan sistem navigasi sidebar sudah aktif. Fitur pada halaman
        <strong>{{ $title }}</strong> akan diimplementasikan pada tahap berikutnya sesuai roadmap.
    </x-ui.alert>

    <x-ui.card :title="$title" subtitle="Pratinjau komponen kartu dan status sistem">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-lg border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500">Environment</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ app()->environment() }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500">Database Driver</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ config('database.default') }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500">Status Setup</p>
                <div class="mt-1">
                    <x-ui.badge variant="success">Siap ke Tahap 3</x-ui.badge>
                </div>
            </div>
        </div>
    </x-ui.card>
@endsection