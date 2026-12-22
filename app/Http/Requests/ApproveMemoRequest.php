<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('memo_number') && is_string($this->memo_number)) {
            $this->merge([
                'memo_number' => preg_replace('/\s+/', ' ', trim($this->memo_number)),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $memoId = $this->route('memo')?->id;

        return [
            'memo_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('memos', 'memo_number')->ignore($memoId),
            ],
            'subject' => ['required', 'string', 'max:255'],
            'sender' => ['required', 'string', 'max:150'],
            'recipient' => ['required', 'string', 'max:150'],
            'memo_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'memo_number.required' => 'Nomor memo wajib diisi sebelum menyetujui arsip.',
            'memo_number.unique' => 'Nomor memo ini sudah terdaftar di arsip lain. Duplikasi arsip tidak diizinkan.',
            'subject.required' => 'Perihal memo wajib diisi.',
            'sender.required' => 'Pengirim memo wajib diisi.',
            'recipient.required' => 'Penerima memo wajib diisi.',
            'memo_date.required' => 'Tanggal memo wajib diisi.',
        ];
    }
}