@extends('layouts.app')

@section('title', 'Upload Memo')
@section('page-title', 'Upload Memo PDF')
@section('page-subtitle', 'Unggah satu dokumen PDF digital untuk ekstraksi teks otomatis')

@section('header-actions')
    <a href="{{ route('memos.index') }}"
       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
        <i data-lucide="archive" class="h-4 w-4"></i>
        <span>Lihat Arsip</span>
    </a>
@endsection

@section('content')
    @php
        $maxMb = round($maxFileSizeKb / 1024, 1);
    @endphp

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Panel Upload & Info File --}}
        <div class="lg:col-span-5">
            <x-ui.card title="Pilih Dokumen PDF" subtitle="Maksimal {{ $maxMb }} MB • PDF digital (non-scan)">
                <form id="pdf-upload-form"
                      method="POST"
                      action="{{ route('memos.upload.store') }}"
                      enctype="multipart/form-data"
                      class="space-y-5">
                    @csrf

                    <div>
                        <label id="dropzone"
                               for="pdf_file"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-6 py-10 text-center transition-colors hover:border-slate-400 hover:bg-slate-100/70">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-slate-700 shadow-xs">
                                <i data-lucide="upload" class="h-5 w-5"></i>
                            </div>
                            <p class="mt-3 text-sm font-medium text-slate-800">
                                Klik untuk memilih file PDF atau seret ke area ini
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Hanya 1 file <code>.pdf</code> per proses • Maks. {{ $maxMb }} MB
                            </p>
                            <input id="pdf_file"
                                   name="pdf_file"
                                   type="file"
                                   accept=".pdf,application/pdf"
                                   required
                                   class="sr-only">
                        </label>

                        @error('pdf_file')
                            <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Informasi File Terpilih --}}
                    <div id="file-info-box" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-start gap-3">
                            <div class="rounded-lg bg-white p-2 text-slate-700 shadow-2xs">
                                <i data-lucide="file-check" class="h-5 w-5"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p id="selected-file-name" class="truncate text-sm font-semibold text-slate-900"></p>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span>Ukuran: <strong id="selected-file-size" class="text-slate-700"></strong></span>
                                    <span>Tipe: <strong id="selected-file-type" class="text-slate-700"></strong></span>
                                </div>
                                <p id="selected-file-warning" class="mt-1.5 hidden text-xs font-medium text-rose-600"></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <button id="submit-upload-btn"
                                type="submit"
                                disabled
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300">
                            <i data-lucide="file-text" class="h-4 w-4"></i>
                            <span id="submit-btn-label">Unggah &amp; Mulai Ekstraksi</span>
                        </button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        {{-- Panel Preview Dokumen --}}
        <div class="lg:col-span-7">
            <x-ui.card title="Pratinjau Dokumen PDF" subtitle="Periksa isi dokumen sebelum memulai ekstraksi" :padding="false">
                <div id="preview-empty" class="flex h-[520px] flex-col items-center justify-center px-6 text-center text-slate-500">
                    <div class="rounded-full bg-slate-100 p-4 text-slate-400">
                        <i data-lucide="file-text" class="h-8 w-8"></i>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada dokumen dipilih</p>
                    <p class="mt-1 text-xs text-slate-500">Pratinjau PDF akan tampil di sini setelah Anda memilih file.</p>
                </div>

                <iframe id="pdf-preview-frame"
                        title="Pratinjau PDF"
                        class="hidden h-[520px] w-full rounded-b-xl border-0 bg-slate-100"></iframe>
            </x-ui.card>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const maxBytes = {{ $maxFileSizeKb * 1024 }};
            const input = document.getElementById('pdf_file');
            const dropzone = document.getElementById('dropzone');
            const infoBox = document.getElementById('file-info-box');
            const fileNameEl = document.getElementById('selected-file-name');
            const fileSizeEl = document.getElementById('selected-file-size');
            const fileTypeEl = document.getElementById('selected-file-type');
            const warningEl = document.getElementById('selected-file-warning');
            const submitBtn = document.getElementById('submit-upload-btn');
            const submitLabel = document.getElementById('submit-btn-label');
            const previewEmpty = document.getElementById('preview-empty');
            const previewFrame = document.getElementById('pdf-preview-frame');
            const uploadForm = document.getElementById('pdf-upload-form');

            let currentBlobUrl = null;

            const formatSize = (bytes) => {
                if (bytes < 1024) return `${bytes} B`;
                if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            };

            const handleSelectedFile = (file) => {
                if (!file) return;

                infoBox.classList.remove('hidden');
                fileNameEl.textContent = file.name;
                fileSizeEl.textContent = formatSize(file.size);
                fileTypeEl.textContent = file.type || 'Tidak diketahui';

                const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                const isWithinSize = file.size <= maxBytes;

                warningEl.classList.add('hidden');
                warningEl.textContent = '';

                if (!isPdf) {
                    warningEl.textContent = 'File harus berformat PDF (.pdf).';
                    warningEl.classList.remove('hidden');
                    submitBtn.disabled = true;
                    previewFrame.classList.add('hidden');
                    previewEmpty.classList.remove('hidden');
                    return;
                }

                if (!isWithinSize) {
                    warningEl.textContent = `Ukuran file melebihi batas maksimal (${formatSize(maxBytes)}).`;
                    warningEl.classList.remove('hidden');
                    submitBtn.disabled = true;
                    previewFrame.classList.add('hidden');
                    previewEmpty.classList.remove('hidden');
                    return;
                }

                if (currentBlobUrl) {
                    URL.revokeObjectURL(currentBlobUrl);
                }

                currentBlobUrl = URL.createObjectURL(file);
                previewFrame.src = currentBlobUrl;
                previewEmpty.classList.add('hidden');
                previewFrame.classList.remove('hidden');
                submitBtn.disabled = false;
            };

            input.addEventListener('change', () => {
                if (input.files && input.files[0]) {
                    handleSelectedFile(input.files[0]);
                }
            });

            ['dragenter', 'dragover'].forEach((evt) => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('border-slate-900', 'bg-slate-100');
                });
            });

            ['dragleave', 'drop'].forEach((evt) => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('border-slate-900', 'bg-slate-100');
                });
            });

            dropzone.addEventListener('drop', (e) => {
                const files = e.dataTransfer?.files;
                if (files && files.length > 0) {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    input.files = dt.files;
                    handleSelectedFile(files[0]);
                }
            });

            uploadForm.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitLabel.textContent = 'Mengunggah & Mengekstrak...';
            });
        });
    </script>
@endsection