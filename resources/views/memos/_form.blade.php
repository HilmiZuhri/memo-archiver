@php
    $isEdit = isset($memo);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="memo_number" class="block text-sm font-medium text-slate-700">
            Nomor Memo <span class="text-rose-600">*</span>
        </label>
        <input id="memo_number"
               name="memo_number"
               type="text"
               value="{{ old('memo_number', $memo->memo_number ?? '') }}"
               placeholder="Contoh: 001/MEMO/HR/III/2026"
               required
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
        @error('memo_number')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="memo_date" class="block text-sm font-medium text-slate-700">
            Tanggal Memo <span class="text-rose-600">*</span>
        </label>
        <input id="memo_date"
               name="memo_date"
               type="date"
               value="{{ old('memo_date', isset($memo->memo_date) ? $memo->memo_date->format('Y-m-d') : '') }}"
               required
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
        @error('memo_date')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="subject" class="block text-sm font-medium text-slate-700">
            Perihal / Subject <span class="text-rose-600">*</span>
        </label>
        <input id="subject"
               name="subject"
               type="text"
               value="{{ old('subject', $memo->subject ?? '') }}"
               required
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
        @error('subject')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="sender" class="block text-sm font-medium text-slate-700">
            Pengirim / From <span class="text-rose-600">*</span>
        </label>
        <input id="sender"
               name="sender"
               type="text"
               value="{{ old('sender', $memo->sender ?? '') }}"
               required
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
        @error('sender')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="recipient" class="block text-sm font-medium text-slate-700">
            Penerima / To <span class="text-rose-600">*</span>
        </label>
        <input id="recipient"
               name="recipient"
               type="text"
               value="{{ old('recipient', $memo->recipient ?? '') }}"
               required
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
        @error('recipient')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="block text-sm font-medium text-slate-700">
            Status Arsip <span class="text-rose-600">*</span>
        </label>
        <select id="status"
                name="status"
                required
                class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">
            @php
                $statuses = $isEdit
                    ? \App\Enums\MemoStatus::cases()
                    : [\App\Enums\MemoStatus::APPROVED, \App\Enums\MemoStatus::NEEDS_REVIEW];
                $currentStatus = old('status', $memo->status->value ?? \App\Enums\MemoStatus::APPROVED->value);
            @endphp
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption->value }}" @selected($currentStatus === $statusOption->value)>
                    {{ $statusOption->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="block text-sm font-medium text-slate-700">
            Keterangan / Notes
        </label>
        <textarea id="notes"
                  name="notes"
                  rows="3"
                  class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none">{{ old('notes', $memo->notes ?? '') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>