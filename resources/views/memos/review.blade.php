@extends('layouts.app')

@section('title', 'Review Metadata Memo')
@section('page-title', 'Review & Persetujuan Metadata')
@section('page-subtitle', $memo->original_filename ?? "Dokumen Memo #{$memo->id}")

@section('header-actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('memos.show', $memo) }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Detail</span>
        </a>
        <x-ui.badge :variant="$memo->status->badgeVariant()" class="px-3 py-1.5 text-xs">
            {{ $memo->status->label() }}
        </x-ui.badge>
    </div>
@endsection

@section('content')
    @if ($duplicateByFileHash)
        <x-ui.alert type="warning" title="Peringatan: File PDF Identik Terdeteksi">
            Dokumen PDF dengan isi file yang sama persis sudah pernah diunggah sebelumnya
            (<strong>{{ $duplicateByFileHash->memo_number ?? ($duplicateByFileHash->original_filename ?? "#{$duplicateByFileHash->id}") }}</strong> —
            {{ $duplicateByFileHash->status->label() }}).
            <a href="{{ route('memos.show', $duplicateByFileHash) }}"
               target="_blank"
               rel="noopener"
               class="ml-1 font-semibold underline hover:no-underline">
                Lihat arsip tersebut
            </a>
        </x-ui.alert>
    @endif

    @if ($memo->error_message)
        <x-ui.alert type="info" title="Pengisian Manual Diperlukan">
            Ekstraksi otomatis tidak berhasil ({{ $memo->error_message }}). Anda tetap dapat memeriksa pratinjau dokumen di samping kanan dan mengisi metadata secara manual di bawah ini.
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Panel Kiri: Form Koreksi & Approval --}}
        <div class="lg:col-span-6">
            <x-ui.card title="Verifikasi Metadata Memo"
                       subtitle="Periksa, koreksi, atau lengkapi field sebelum menyetujui arsip.">
                @if ($memo->extraction?->parser_template)
                    <x-slot:headerActions>
                        <x-ui.badge variant="neutral">
                            Template: {{ $memo->extraction->parser_template }}
                        </x-ui.badge>
                    </x-slot:headerActions>
                @endif

                <form id="review-form" method="POST" action="{{ route('memos.approve', $memo) }}" class="space-y-4">
                    @csrf

                    {{-- Nomor Memo + Live Duplicate Warning --}}
                    <div>
                        <label for="memo_number" class="block text-sm font-medium text-slate-700">
                            Nomor Memo <span class="text-rose-600">*</span>
                        </label>
                        <input id="memo_number"
                               name="memo_number"
                               type="text"
                               value="{{ old('memo_number', $formValues['memo_number']) }}"
                               placeholder="Contoh: M-06/521/2026"
                               required
                               autocomplete="off"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">

                        @if (! empty($extracted['memo_number']))
                            <p class="mt-1 text-[11px] text-slate-500">Teridentifikasi otomatis oleh parser — mohon verifikasi kesesuaian.</p>
                        @elseif ($memo->extraction)
                            <p class="mt-1 text-[11px] text-amber-600">Tidak ditemukan oleh parser — silakan isi manual.</p>
                        @endif

                        @error('memo_number')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror

                        <div id="duplicate-warning"
                             @class([
                                 'mt-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800',
                                 'hidden' => ! $duplicateByNumber,
                             ])>
                            <div class="flex items-start gap-2">
                                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600"></i>
                                <div>
                                    <p class="font-semibold">Nomor memo duplikat terdeteksi!</p>
                                    <p id="duplicate-warning-text" class="mt-0.5">
                                        @if ($duplicateByNumber)
                                            Nomor <strong>{{ $duplicateByNumber->memo_number }}</strong> sudah terdaftar
                                            ({{ $duplicateByNumber->subject ?? 'Tanpa perihal' }} — {{ $duplicateByNumber->status->label() }}).
                                        @endif
                                    </p>
                                    <a id="duplicate-warning-link"
                                       href="{{ $duplicateByNumber ? route('memos.show', $duplicateByNumber) : '#' }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="mt-1 inline-flex items-center gap-1 font-semibold underline hover:no-underline">
                                        <span>Buka arsip yang sudah ada</span>
                                        <i data-lucide="external-link" class="h-3 w-3"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tanggal Memo --}}
                    <div>
                        <label for="memo_date" class="block text-sm font-medium text-slate-700">
                            Tanggal Memo <span class="text-rose-600">*</span>
                        </label>
                        <input id="memo_date"
                               name="memo_date"
                               type="date"
                               value="{{ old('memo_date', $formValues['memo_date']) }}"
                               required
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
                        @if (empty($extracted['memo_date']) && $memo->extraction)
                            <p class="mt-1 text-[11px] text-amber-600">Tidak ditemukan oleh parser — silakan isi manual.</p>
                        @endif
                        @error('memo_date')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Perihal --}}
                    <div>
                        <label for="subject" class="block text-sm font-medium text-slate-700">
                            Perihal / Subject <span class="text-rose-600">*</span>
                        </label>
                        <input id="subject"
                               name="subject"
                               type="text"
                               value="{{ old('subject', $formValues['subject']) }}"
                               required
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
                        @if (empty($extracted['subject']) && $memo->extraction)
                            <p class="mt-1 text-[11px] text-amber-600">Tidak ditemukan oleh parser — silakan isi manual.</p>
                        @endif
                        @error('subject')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Pengirim --}}
                    <div>
                        <label for="sender" class="block text-sm font-medium text-slate-700">
                            Pengirim / From <span class="text-rose-600">*</span>
                        </label>
                        <input id="sender"
                               name="sender"
                               type="text"
                               value="{{ old('sender', $formValues['sender']) }}"
                               required
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
                        @if (empty($extracted['sender']) && $memo->extraction)
                            <p class="mt-1 text-[11px] text-amber-600">Tidak ditemukan oleh parser — silakan isi manual.</p>
                        @endif
                        @error('sender')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Penerima --}}
                    <div>
                        <label for="recipient" class="block text-sm font-medium text-slate-700">
                            Penerima / To <span class="text-rose-600">*</span>
                        </label>
                        <input id="recipient"
                               name="recipient"
                               type="text"
                               value="{{ old('recipient', $formValues['recipient']) }}"
                               required
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
                        @if (empty($extracted['recipient']) && $memo->extraction)
                            <p class="mt-1 text-[11px] text-amber-600">Tidak ditemukan oleh parser — silakan isi manual.</p>
                        @endif
                        @error('recipient')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Keterangan --}}
                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700">
                            Keterangan / Notes <span class="text-xs font-normal text-slate-400">(opsional)</span>
                        </label>
                        <textarea id="notes"
                                  name="notes"
                                  rows="3"
                                  class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">{{ old('notes', $formValues['notes']) }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="flex flex-col gap-2.5 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit"
                                formaction="{{ route('memos.review.draft', $memo) }}"
                                formnovalidate
                                onclick="setDraftMethod()"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            <i data-lucide="save" class="h-4 w-4"></i>
                            <span>Simpan Draft</span>
                        </button>

                        <button id="approve-btn"
                                type="submit"
                                @disabled((bool) $duplicateByNumber)
                                onclick="setApproveMethod()"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                            <i data-lucide="check" class="h-4 w-4"></i>
                            <span>Setujui &amp; Simpan Arsip</span>
                        </button>
                    </div>

                    <input id="review-method-override" type="hidden" name="_method" value="POST">
                </form>
            </x-ui.card>
        </div>

        {{-- Panel Kanan (Sticky): Tab PDF Preview & Teks Mentah --}}
        <div class="lg:col-span-6">
            <div class="lg:sticky lg:top-24">
                <x-ui.card :padding="false">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                        <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-1">
                            <button type="button"
                                    id="tab-btn-pdf"
                                    onclick="switchPreviewTab('pdf')"
                                    class="rounded-md bg-white px-3 py-1.5 text-xs font-medium text-slate-900 shadow-2xs">
                                Pratinjau PDF
                            </button>
                            <button type="button"
                                    id="tab-btn-text"
                                    onclick="switchPreviewTab('text')"
                                    class="rounded-md px-3 py-1.5 text-xs font-medium text-slate-600 hover:text-slate-900">
                                Teks Hasil Ekstraksi
                            </button>
                        </div>

                        @if ($memo->hasPdfFile())
                            <a href="{{ route('memos.file.preview', $memo) }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-slate-900">
                                <span>Tab Baru</span>
                                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                            </a>
                        @endif
                    </div>

                    {{-- Tab PDF --}}
                    <div id="tab-panel-pdf">
                        @if ($memo->hasPdfFile())
                            <iframe src="{{ route('memos.file.preview', $memo) }}"
                                    title="Pratinjau Dokumen {{ $memo->original_filename }}"
                                    class="h-[680px] w-full rounded-b-xl border-0 bg-slate-100"></iframe>
                        @else
                            <div class="flex h-[400px] items-center justify-center p-6 text-center text-sm text-slate-500">
                                Memo ini tidak memiliki lampiran file PDF.
                            </div>
                        @endif
                    </div>

                    {{-- Tab Teks Mentah --}}
                    <div id="tab-panel-text" class="hidden p-4">
                        @if ($memo->extraction?->raw_text)
                            <pre class="h-[648px] overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap text-slate-700">{{ $memo->extraction->raw_text }}</pre>
                        @else
                            <div class="flex h-[320px] items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-xs text-slate-500">
                                Tidak ada teks hasil ekstraksi pada dokumen ini.
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>

    <script>
        function setDraftMethod() {
            document.getElementById('review-method-override').value = 'PATCH';
        }

        function setApproveMethod() {
            document.getElementById('review-method-override').value = 'POST';
        }

        function switchPreviewTab(tab) {
            const pdfPanel = document.getElementById('tab-panel-pdf');
            const textPanel = document.getElementById('tab-panel-text');
            const pdfBtn = document.getElementById('tab-btn-pdf');
            const textBtn = document.getElementById('tab-btn-text');

            if (tab === 'pdf') {
                pdfPanel.classList.remove('hidden');
                textPanel.classList.add('hidden');
                pdfBtn.classList.add('bg-white', 'text-slate-900', 'shadow-2xs');
                pdfBtn.classList.remove('text-slate-600');
                textBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-2xs');
                textBtn.classList.add('text-slate-600');
            } else {
                pdfPanel.classList.add('hidden');
                textPanel.classList.remove('hidden');
                textBtn.classList.add('bg-white', 'text-slate-900', 'shadow-2xs');
                textBtn.classList.remove('text-slate-600');
                pdfBtn.classList.remove('bg-white', 'text-slate-900', 'shadow-2xs');
                pdfBtn.classList.add('text-slate-600');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('memo_number');
            const warningBox = document.getElementById('duplicate-warning');
            const warningText = document.getElementById('duplicate-warning-text');
            const warningLink = document.getElementById('duplicate-warning-link');
            const approveBtn = document.getElementById('approve-btn');
            const checkUrl = @json(route('memos.check-duplicate'));
            const ignoreId = @json($memo->id);

            let debounceTimer = null;

            const runDuplicateCheck = async () => {
                const value = input.value.trim();
                if (value === '') {
                    warningBox.classList.add('hidden');
                    approveBtn.disabled = false;
                    return;
                }

                try {
                    const url = new URL(checkUrl, window.location.origin);
                    url.searchParams.set('memo_number', value);
                    url.searchParams.set('ignore_id', ignoreId);

                    const res = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.exists && data.memo) {
                        warningText.textContent = `Nomor ${data.memo.memo_number} sudah terdaftar (${data.memo.subject ?? 'Tanpa perihal'} — ${data.memo.status_label}).`;
                        warningLink.href = data.memo.url;
                        warningBox.classList.remove('hidden');
                        approveBtn.disabled = true;
                    } else {
                        warningBox.classList.add('hidden');
                        approveBtn.disabled = false;
                    }
                } catch (err) {
                    // Validasi akhir tetap dijalankan di server
                }
            };

            input.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(runDuplicateCheck, 350);
            });

            input.addEventListener('blur', runDuplicateCheck);
        });
    </script>
@endsection