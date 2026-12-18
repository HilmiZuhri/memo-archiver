@extends('layouts.app')

@section('title', 'Activity Logs')
@section('page-title', 'Activity Logs')
@section('page-subtitle', 'Catatan audit trail seluruh aktivitas pengguna pada sistem')

@section('content')
    <x-ui.card :padding="false">
        @if ($logs->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                Belum ada aktivitas yang tercatat.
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