<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Memo Archive System') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <div class="flex min-h-screen">
        {{-- Mobile Backdrop --}}
        <div id="sidebar-backdrop"
             class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

        {{-- Sidebar Navigation --}}
        <aside id="app-sidebar"
               class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:static lg:translate-x-0">
            {{-- Brand --}}
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-white">
                        <i data-lucide="file-text" class="h-5 w-5"></i>
                    </div>
                    <div class="leading-tight">
                        <span class="block text-sm font-semibold text-slate-900">Memo Archive</span>
                        <span class="block text-[11px] text-slate-500">Document Management</span>
                    </div>
                </a>

                <button id="sidebar-close-btn"
                        type="button"
                        class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
                        aria-label="Tutup menu">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            {{-- Primary Menu --}}
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu Utama">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                    Menu Utama
                </p>

                <x-sidebar-link :href="route('dashboard')"
                                icon="layout-dashboard"
                                :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-sidebar-link>

                <x-sidebar-link :href="route('memos.upload')"
                                icon="upload"
                                :active="request()->routeIs('memos.upload')">
                    Upload Memo
                </x-sidebar-link>

                <x-sidebar-link :href="route('memos.index')"
                                icon="archive"
                                :active="request()->routeIs('memos.index', 'memos.show', 'memos.edit', 'memos.create')">
                    Memo Archives
                </x-sidebar-link>

                <x-sidebar-link :href="route('activity-logs.index')"
                                icon="activity"
                                :active="request()->routeIs('activity-logs.*')">
                    Activity Logs
                </x-sidebar-link>

                <div class="pt-4">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                        Sistem
                    </p>

                    <x-sidebar-link :href="route('settings.index')"
                                    icon="settings"
                                    :active="request()->routeIs('settings.*')">
                        Settings
                    </x-sidebar-link>
                </div>
            </nav>

            {{-- Sidebar Footer --}}
            <div class="border-t border-slate-200 p-4 space-y-3">
                @auth
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-700">
                                <i data-lucide="user" class="h-4 w-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    title="Keluar"
                                    class="rounded-md p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                                <i data-lucide="log-out" class="h-4 w-4"></i>
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </aside>

        {{-- Main Content Wrapper --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top Header --}}
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button id="sidebar-open-btn"
                            type="button"
                            class="rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                            aria-label="Buka menu">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>

                    <div>
                        <h1 class="text-lg font-semibold text-slate-900">
                            @yield('page-title', 'Dashboard')
                        </h1>
                        @hasSection('page-subtitle')
                            <p class="hidden text-xs text-slate-500 sm:block">
                                @yield('page-subtitle')
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @yield('header-actions')
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-7xl space-y-6">
                    @if (session('success'))
                        <x-ui.alert type="success" title="Berhasil">
                            {{ session('success') }}
                        </x-ui.alert>
                    @endif

                    @if (session('error'))
                        <x-ui.alert type="error" title="Terjadi Kesalahan">
                            {{ session('error') }}
                        </x-ui.alert>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>