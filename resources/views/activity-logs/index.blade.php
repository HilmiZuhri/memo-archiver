@extends('layouts.app')

@section('title', 'Activity Logs')
@section('page-title', 'Activity Logs')
@section('page-subtitle', 'Catatan audit trail seluruh aktivitas pengguna pada sistem')

@section('content')
    <x-ui.card :padding="false">
        <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text"
                       name="q"
                       value="{{ $keyword }}"
                       placeholder="Cari deskripsi aktivitas atau nama pengguna..."
                       class="block w-full rounded-lg border border-slate-300 bg-white py-2 pr-3.5 pl-9 text-sm text-slate-900 focus:border-slate-900 focus:outline-none">
            </div>

            <select name="action"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-slate-900 focus:outline-none">
                <option value="">Semua Aksi</option>
                @foreach (\App\Enums\ActivityAction::cases() as $actionOpt)
                    <option value="{{ $actionOpt->value }}" @selected($actionFilter === $actionOpt->value)>
                        {{ $actionOpt->label() }}
                    </option>
                @endforeach
            </select>

            <button type="submit"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Filter
            </button>

            @if ($actionFilter !== '' || $keyword !== '')
                <a href="{{ route('activity-logs.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                   title="Reset Filter">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                </a>
            @endif
        </form>

        @if ($logs->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                Tidak ada catatan aktivitas yang sesuai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-6 py-3.5">Waktu</th>
                            <th class="px-6 py-3.5">Pengguna</th>
                            <th class="px-6 py-3.5">Aksi</th>
                            <th class="px-6 py-3.5">Deskripsi</th>
                            <th class="px-6 py-3.5">Memo Terkait</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5 text-xs whitespace-nowrap text-slate-500">
                                    {{ $log->created_at?->format('d M Y H:i:s') }}
                                </td>
                                <td class="px-6 py-3.5 font-medium whitespace-nowrap text-slate-800">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <x-ui.badge :variant="$log->action->badgeVariant()">
                                        {{ $log->action->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-3.5 text-slate-700">{{ $log->description }}</td>
                                <td class="px-6 py-3.5 text-xs whitespace-nowrap">
                                    @if ($log->memo)
                                        <a href="{{ route('memos.show', $log->memo) }}" class="font-medium text-slate-800 hover:underline">
                                            {{ $log->memo->memo_number ?? "#{$log->memo->id}" }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
@endsection