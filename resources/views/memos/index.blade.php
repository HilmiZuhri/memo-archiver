@extends('layouts.app')

@section('title', 'Memo Archives')
@section('page-title', 'Memo Archives')
@section('page-subtitle', 'Kelola seluruh dokumen dan metadata arsip memo perusahaan')

@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('memos.create') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Input Manual</span>
        </a>
        <a href="{{ route('memos.upload') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">
            <i data-lucide="upload" class="h-4 w-4"></i>
            <span>Upload PDF</span>
        </a>
    </div>
@endsection

@section('content')
    <x-ui.card :padding="false">
        @if ($memos->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="rounded-full bg-slate-100 p-3 text-slate-400">
                    <i data-lucide="folder-open" class="h-6 w-6"></i>
                </div>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">Belum ada arsip memo</h3>
                <p class="mt-1 text-xs text-slate-500">Mulai dengan mengunggah dokumen PDF atau menambahkan data memo secara manual.</p>
                <a href="{{ route('memos.create') }}"
                   class="mt-4 inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Memo Pertama</span>
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-6 py-3.5">Nomor Memo</th>
                            <th class="px-6 py-3.5">Perihal</th>
                            <th class="px-6 py-3.5">Pengirim</th>
                            <th class="px-6 py-3.5">Penerima</th>
                            <th class="px-6 py-3.5">Tgl Memo</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Tgl Arsip</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($memos as $memo)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4 font-medium whitespace-nowrap text-slate-900">
                                    {{ $memo->memo_number ?? '—' }}
                                </td>
                                <td class="max-w-xs px-6 py-4">
                                    <a href="{{ route('memos.show', $memo) }}"
                                       class="line-clamp-2 font-medium text-slate-800 hover:text-slate-950 hover:underline">
                                        {{ $memo->subject ?? ($memo->original_filename ?? 'Tanpa Perihal') }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ $memo->sender ?? '—' }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $memo->recipient ?? '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                    {{ $memo->memo_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <x-ui.badge :variant="$memo->status->badgeVariant()">
                                        {{ $memo->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 text-xs whitespace-nowrap text-slate-500">
                                    {{ ($memo->approved_at ?? $memo->created_at)?->format('d M Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        @if ($memo->status !== \App\Enums\MemoStatus::APPROVED)
                                            <a href="{{ route('memos.review', $memo) }}"
                                               title="Review & Setujui"
                                               class="rounded-md p-1.5 text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700">
                                                <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('memos.show', $memo) }}"
                                           title="Detail"
                                           class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                        </a>
                                        <a href="{{ route('memos.edit', $memo) }}"
                                           title="Edit"
                                           class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                        <button type="button"
                                                title="Hapus"
                                                data-delete-url="{{ route('memos.destroy', $memo) }}"
                                                data-memo-label="{{ $memo->memo_number ?? ($memo->subject ?? "#{$memo->id}") }}"
                                                onclick="openDeleteModal(this)"
                                                class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($memos->hasPages())
                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $memos->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>

    {{-- Modal Konfirmasi Hapus --}}
    <div id="delete-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start gap-3">
                <div class="rounded-full bg-rose-50 p-2 text-rose-600">
                    <i data-lucide="alert-triangle" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Hapus Arsip Memo?</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Anda akan menghapus arsip <strong id="delete-memo-label" class="text-slate-900"></strong>.
                        Tindakan ini permanen dan file PDF terkait (jika ada) juga akan dihapus.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <button type="button"
                        onclick="closeDeleteModal()"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <form id="delete-memo-form" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openDeleteModal(button) {
            const modal = document.getElementById('delete-modal');
            const form = document.getElementById('delete-memo-form');
            const label = document.getElementById('delete-memo-label');

            form.action = button.dataset.deleteUrl;
            label.textContent = button.dataset.memoLabel;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteModal() {
            const modal = document.getElementById('delete-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endsection