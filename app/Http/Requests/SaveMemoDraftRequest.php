<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMemoDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('memo_number') && is_string($this->memo_number)) {
            $normalized = preg_replace('/\s+/', ' ', trim($this->memo_number));
            $this->merge([
                'memo_number' => $normalized === '' ? null : $normalized,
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
                'nullable',
                'string',
                'max:100',
                Rule::unique('memos', 'memo_number')->ignore($memoId),
            ],
            'subject' => ['nullable', 'string', 'max:255'],
            'sender' => ['nullable', 'string', 'max:150'],
            'recipient' => ['nullable', 'string', 'max:150'],
            'memo_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'memo_number.unique' => 'Nomor memo ini sudah digunakan oleh arsip memo lain.',
        ];
    }
}