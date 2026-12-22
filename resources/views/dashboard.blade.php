@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan pengarsipan memo, status pemrosesan, dan aktivitas terbaru')

@section('header-actions')
    <a href="{{ route('memos.upload') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">
        <i data-lucide="upload" class="h-4 w-4"></i>
        <span>Upload PDF</span>
    </a>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('memos.index', ['status' => 'approved']) }}"
           class="block rounded-xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-slate-300">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Berhasil Diarsipkan</p>
                <div class="rounded-lg bg-emerald-50 p-2 text-emerald-600">
                    <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($kpis['approved']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Status <span class="font-medium text-emerald-700">approved</span></p>
        </a>

        <a href="{{ route('memos.index', ['status' => 'uploaded']) }}"
           class="block rounded-xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-slate-300">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Baru Diunggah</p>
                <div class="rounded-lg bg-sky-50 p-2 text-sky-600">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($kpis['uploaded']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Menunggu proses ekstraksi</p>
        </a>

        <a href="{{ route('memos.index', ['status' => 'needs_review']) }}"
           class="block rounded-xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-slate-300">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Membutuhkan Review</p>
                <div class="rounded-lg bg-amber-50 p-2 text-amber-600">
                    <i data-lucide="clock" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($kpis['needs_review']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Menunggu verifikasi staf</p>
        </a>

        <a href="{{ route('memos.index', $kpis['failed'] > 0 ? ['status' => 'failed'] : []) }}"
           class="block rounded-xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-slate-300">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Dokumen Memo</p>
                <div class="rounded-lg bg-slate-100 p-2 text-slate-700">
                    <i data-lucide="archive" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($kpis['total']) }}</p>
            <p class="mt-1 text-xs text-slate-500">
                @if ($kpis['failed'] > 0)
                    <span class="font-medium text-rose-600">{{ $kpis['failed'] }} gagal diproses</span>
                @else
                    Semua dokumen dalam kondisi baik
                @endif
            </p>
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Statistik Bulanan --}}
        <div class="lg:col-span-2">
            <x-ui.card title="Statistik Pengarsipan Bulanan" subtitle="Jumlah memo masuk dan diarsipkan berdasarkan tahun">
                <x-slot:headerActions>
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <label for="year-filter" class="text-xs text-slate-500">Tahun:</label>
                        <select id="year-filter"
                                name="year"
                                onchange="this.form.submit()"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-slate-900 focus:outline-none">
                            @foreach ($availableYears as $yr)
                                <option value="{{ $yr }}" @selected($yr === $selectedYear)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </form>
                </x-slot:headerActions>

                @php
                    $maxTotal = max(collect($monthlyStats)->max('total') ?? 0, 1);
                @endphp

                <div class="space-y-4">
                    <div class="grid grid-cols-12 items-end gap-2 pt-4" style="height: 220px;">
                        @foreach ($monthlyStats as $item)
                            @php
                                $totalHeight = (int) round(($item['total'] / $maxTotal) * 100);
                                $approvedHeight = (int) round(($item['approved'] / $maxTotal) * 100);
                            @endphp
                            <div class="flex h-full flex-col items-center justify-end gap-1.5">
                                <span class="text-[10px] font-medium text-slate-500">{{ $item['total'] > 0 ? $item['total'] : '' }}</span>
                                <div class="relative flex w-full max-w-7 items-end justify-center overflow-hidden rounded-t-md bg-slate-100"
                                     style="height: 150px;"
                                     title="{{ $item['label'] }} {{ $selectedYear }}: {{ $item['approved'] }} diarsipkan / {{ $item['total'] }} total">
                                    <div class="w-full bg-slate-300 transition-all"
                                         style="height: {{ $totalHeight }}%;"></div>
                                    <div class="absolute bottom-0 w-full bg-slate-900 transition-all"
                                         style="height: {{ $approvedHeight }}%;"></div>
                                </div>
                                <span class="text-[11px] font-medium text-slate-600">{{ $item['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-end gap-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-slate-900"></span> Diarsipkan (Approved)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-slate-300"></span> Total Masuk
                        </span>
                    </div>
                </div>
            </x-ui.card>
        </div>

        {{-- Aktivitas Terbaru --}}
        <div>
            <x-ui.card title="Aktivitas Terbaru" subtitle="8 catatan aktivitas terakhir" :padding="false">
                <x-slot:headerActions>
                    <a href="{{ route('activity-logs.index') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">
                        Lihat Semua
                    </a>
                </x-slot:headerActions>

                @if ($recentActivities->isEmpty())
                    <div class="p-6 text-center text-sm text-slate-500">
                        Belum ada aktivitas tercatat.
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentActivities as $log)
                            <li class="px-6 py-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-medium text-slate-900">{{ $log->description }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                            {{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at?->diffForHumans() }}
                                        </p>
                                    </div>
                                    <x-ui.badge :variant="$log->action->badgeVariant()">
                                        {{ $log->action->label() }}
                                    </x-ui.badge>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection