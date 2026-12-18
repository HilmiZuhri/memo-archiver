@extends('layouts.app')

@section('title', $memo->memo_number ?? 'Detail Memo')
@section('page-title', $memo->memo_number ?? 'Detail Dokumen Memo')
@section('page-subtitle', $memo->subject ?? ($memo->original_filename ?? 'Metadata arsip memo'))

@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('memos.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Daftar Arsip</span>
        </a>
        <a href="{{ route('memos.edit', $memo) }}"
           class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            <span>Edit Metadata</span>
        </a>
    </div>
@endsection

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Metadata Memo">
                <x-slot:headerActions>
                    <x-ui.badge :variant="$memo->status->badgeVariant()">
                        {{ $memo->status->label() }}
                    </x-ui.badge>
                </x-slot:headerActions>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Nomor Memo</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $memo->memo_number ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tanggal Memo</dt>
                        <dd class="mt-1 text-sm text-slate-900">{{ $memo->memo_date?->format('d F Y') ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Perihal / Subject</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">{{ $memo->subject ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Pengirim / From</dt>
                        <dd class="mt-1 text-sm text-slate-900">{{ $memo->sender ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Penerima / To</dt>
                        <dd class="mt-1 text-sm text-slate-900">{{ $memo->recipient ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Keterangan / Notes</dt>
                        <dd class="mt-1 text-sm whitespace-pre-line text-slate-700">{{ $memo->notes ?? '—' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @if ($memo->error_message)
                <x-ui.alert type="error" title="Catatan Kegagalan Ekstraksi">
                    {{ $memo->error_message }}
                </x-ui.alert>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card title="Informasi Pengarsipan">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Diunggah Oleh</dt>
                        <dd class="font-medium text-slate-900">{{ $memo->uploader?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Disetujui Oleh</dt>
                        <dd class="font-medium text-slate-900">{{ $memo->approver?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Waktu Persetujuan</dt>
                        <dd class="text-slate-700">{{ $memo->approved_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">File PDF</dt>
                        <dd class="text-slate-700">
                            {{ $memo->hasPdfFile() ? ($memo->original_filename ?? 'Tersimpan') : 'Input Manual (Tanpa PDF)' }}
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Riwayat Memo" :padding="false">
                @if ($memo->activityLogs->isEmpty())
                    <p class="p-6 text-xs text-slate-500">Belum ada riwayat aktivitas untuk memo ini.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($memo->activityLogs as $log)
                            <li class="px-6 py-3">
                                <p class="text-xs font-medium text-slate-800">{{ $log->description }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    {{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at?->format('d M Y H:i') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection