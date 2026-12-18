@extends('layouts.app')

@section('title', 'Tambah Memo Manual')
@section('page-title', 'Tambah Memo Manual')
@section('page-subtitle', 'Catat metadata memo secara langsung ke dalam arsip')

@section('header-actions')
    <a href="{{ route('memos.index') }}"
       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <x-ui.card title="Informasi Metadata Memo">
        <form method="POST" action="{{ route('memos.store') }}" class="space-y-6">
            @csrf

            @include('memos._form')

            <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                <a href="{{ route('memos.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Simpan Arsip
                </button>
            </div>
        </form>
    </x-ui.card>
@endsection