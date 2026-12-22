<?php

namespace App\Http\Requests;

use App\Services\ExportSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateExportSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'columns' => ['required', 'array'],
            'columns.*.label' => ['required', 'string', 'max:100'],
            'columns.*.enabled' => ['nullable'],
            'columns.*.order' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'columns.*.label.required' => 'Nama kolom ekspor tidak boleh kosong.',
            'columns.*.label.max' => 'Nama kolom ekspor maksimal 100 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $allowedKeys = array_column(
                    app(ExportSettingsService::class)->defaultColumns(),
                    'key'
                );

                $columns = $this->input('columns', []);
                $enabledCount = 0;

                foreach ($columns as $key => $config) {
                    if (! in_array($key, $allowedKeys, true)) {
                        $validator->errors()->add('columns', "Kolom '{$key}' tidak dikenal.");
                        return;
                    }

                    if (! empty($config['enabled'])) {
                        $enabledCount++;
                    }
                }

                if ($enabledCount === 0) {
                    $validator->errors()->add('columns', 'Minimal harus ada 1 kolom yang diaktifkan untuk ekspor.');
                }
            },
        ];
    }
}