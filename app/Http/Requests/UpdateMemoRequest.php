<?php

namespace App\Http\Requests;

use App\Enums\MemoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemoRequest extends FormRequest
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
            'status' => ['required', Rule::in(MemoStatus::values())],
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