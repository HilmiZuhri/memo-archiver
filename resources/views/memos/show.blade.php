@extends('layouts.app')

@section('title', $memo->memo_number ?? ($memo->original_filename ?? 'Detail Memo'))
@section('page-title', $memo->memo_number ?? ($memo->original_filename ?? 'Detail Dokumen Memo'))
@section('page-subtitle', $memo->subject ?? 'Metadata arsip dan hasil ekstraksi teks PDF')

@section('header-actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('memos.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Daftar Arsip</span>
        </a>

        @if ($memo->hasPdfFile())
            <a href="{{ route('memos.file.download', $memo) }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <i data-lucide="download" class="h-4 w-4"></i>
                <span>Unduh PDF</span>
            </a>

            <form method="POST" action="{{ route('memos.extract', $memo) }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    <span>Ekstrak Ulang</span>
                </button>
            </form>
        @endif

        @if ($memo->status !== \App\Enums\MemoStatus::APPROVED)
            <a href="{{ route('memos.review', $memo) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                <span>Review &amp; Setujui</span>
            </a>
        @endif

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
            @if ($memo->error_message)
                <x-ui.alert type="error" title="Proses Ekstraksi Gagal">
                    {{ $memo->error_message }}
                </x-ui.alert>
            @endif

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

            @if ($memo->hasPdfFile())
                <x-ui.card title="Pratinjau Dokumen PDF" :padding="false">
                    <x-slot:headerActions>
                        <a href="{{ route('memos.file.preview', $memo) }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900">
                            <span>Buka di Tab Baru</span>
                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                        </a>
                    </x-slot:headerActions>

                    <iframe src="{{ route('memos.file.preview', $memo) }}"
                            title="Dokumen PDF {{ $memo->original_filename }}"
                            class="h-[520px] w-full rounded-b-xl border-0 bg-slate-100"></iframe>
                </x-ui.card>
            @endif

            @if ($memo->extraction && is_array($memo->extraction->extracted_data))
                <x-ui.card title="Hasil Identifikasi Metadata Otomatis"
                           subtitle="Template: {{ $memo->extraction->parser_template ?? 'unknown' }}">
                    <dl class="grid gap-3 text-xs sm:grid-cols-2">
                        @foreach ([
                            'memo_number' => 'Nomor Memo',
                            'memo_date' => 'Tanggal Memo',
                            'subject' => 'Perihal / Subject',
                            'sender' => 'Pengirim / From',
                            'recipient' => 'Penerima / To',
                            'notes' => 'Keterangan / Notes',
                        ] as $key => $label)
                            @php
                                $val = $memo->extraction->extracted_data[$key] ?? null;
                            @endphp
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 @if (in_array($key, ['subject', 'notes'])) sm:col-span-2 @endif">
                                <dt class="font-medium text-slate-500">{{ $label }}</dt>
                                <dd class="mt-1 font-medium text-slate-900">
                                    @if ($val)
                                        {{ $val }}
                                    @else
                                        <span class="font-normal text-slate-400 italic">Tidak ditemukan — perlu diisi manual</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>
            @endif
            
            @if ($memo->extraction?->raw_text)
                <x-ui.card title="Hasil Ekstraksi Teks Mentah"
                           subtitle="Diekstrak pada {{ $memo->extraction->extracted_at?->format('d M Y H:i') }}">
                    <pre class="max-h-96 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap text-slate-700">{{ $memo->extraction->raw_text }}</pre>
                </x-ui.card>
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
                        <dt class="text-slate-500">Nama File</dt>
                        <dd class="truncate text-right text-slate-700" title="{{ $memo->original_filename }}">
                            {{ $memo->original_filename ?? 'Input Manual' }}
                        </dd>
                    </div>
                    @if ($memo->file_size)
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Ukuran File</dt>
                            <dd class="text-slate-700">{{ number_format($memo->file_size / 1024, 1) }} KB</dd>
                        </div>
                    @endif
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