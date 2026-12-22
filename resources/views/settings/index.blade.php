@extends('layouts.app')

@section('title', 'Settings')
@section('page-title', 'Settings')
@section('page-subtitle', 'Sesuaikan urutan, pilihan, dan nama header kolom ekspor Excel & CSV')

@section('content')
    <x-ui.card title="Konfigurasi Kolom Ekspor Spreadsheet"
               subtitle="Sesuaikan nama header dan urutan kolom agar sesuai dengan template Google Spreadsheet pengarsipan perusahaan.">
        @if ($errors->any())
            <x-ui.alert type="error" title="Validasi Gagal" class="mb-5">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('settings.export-columns.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="w-16 px-4 py-3 text-center">Aktif</th>
                            <th class="px-4 py-3">Field Sistem</th>
                            <th class="px-4 py-3">Nama Header di Spreadsheet</th>
                            <th class="w-36 px-4 py-3 text-center">Urutan</th>
                        </tr>
                    </thead>
                    <tbody id="columns-tbody" class="divide-y divide-slate-200 bg-white">
                        @foreach ($columns as $col)
                            <tr class="column-row hover:bg-slate-50/60" data-key="{{ $col['key'] }}">
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                           name="columns[{{ $col['key'] }}][enabled]"
                                           value="1"
                                           @checked(old("columns.{$col['key']}.enabled", $col['enabled']))
                                           class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                </td>
                                <td class="px-4 py-3">
                                    <span class="block font-medium text-slate-800">{{ $col['default_label'] }}</span>
                                    <code class="text-[11px] text-slate-400">{{ $col['key'] }}</code>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text"
                                           name="columns[{{ $col['key'] }}][label]"
                                           value="{{ old("columns.{$col['key']}.label", $col['label']) }}"
                                           required
                                           maxlength="100"
                                           class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-slate-900 focus:outline-none">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <input type="number"
                                               name="columns[{{ $col['key'] }}][order]"
                                               value="{{ old("columns.{$col['key']}.order", $col['order']) }}"
                                               min="1"
                                               max="100"
                                               readonly
                                               class="order-input w-12 rounded-md border border-slate-200 bg-slate-50 py-1 text-center text-xs font-semibold text-slate-700">
                                        <button type="button"
                                                onclick="moveRow(this, -1)"
                                                title="Geser Naik"
                                                class="rounded-md border border-slate-200 bg-white p-1 text-slate-600 hover:bg-slate-100">
                                            <i data-lucide="arrow-up" class="h-3.5 w-3.5"></i>
                                        </button>
                                        <button type="button"
                                                onclick="moveRow(this, 1)"
                                                title="Geser Turun"
                                                class="rounded-md border border-slate-200 bg-white p-1 text-slate-600 hover:bg-slate-100">
                                            <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                <button type="submit"
                        form="reset-export-settings-form"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    <span>Reset Default</span>
                </button>

                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    <span>Simpan Konfigurasi</span>
                </button>
            </div>
        </form>

        <form id="reset-export-settings-form"
              method="POST"
              action="{{ route('settings.export-columns.reset') }}"
              class="hidden">
            @csrf
        </form>
    </x-ui.card>

    <script>
        function moveRow(button, direction) {
            const tbody = document.getElementById('columns-tbody');
            const row = button.closest('tr');
            if (!row || !tbody) return;

            if (direction === -1 && row.previousElementSibling) {
                tbody.insertBefore(row, row.previousElementSibling);
            } else if (direction === 1 && row.nextElementSibling) {
                tbody.insertBefore(row.nextElementSibling, row);
            }

            // Perbarui nilai order secara berurutan 1..N
            tbody.querySelectorAll('tr.column-row').forEach((tr, index) => {
                const input = tr.querySelector('.order-input');
                if (input) input.value = index + 1;
            });
        }
    </script>
@endsection