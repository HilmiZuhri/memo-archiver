<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMemoUploadRequest extends FormRequest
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
        $maxKb = (int) config('memo.max_file_size_kb', 10240);

        return [
            'pdf_file' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf,application/x-pdf',
                "max:{$maxKb}",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = round(((int) config('memo.max_file_size_kb', 10240)) / 1024, 1);

        return [
            'pdf_file.required' => 'Silakan pilih dokumen PDF memo terlebih dahulu.',
            'pdf_file.file' => 'Input yang diunggah harus berupa file yang valid.',
            'pdf_file.mimes' => 'Hanya dokumen berformat PDF (.pdf) yang diperbolehkan.',
            'pdf_file.mimetypes' => 'Tipe file tidak valid. Pastikan dokumen berupa PDF asli.',
            'pdf_file.max' => "Ukuran file PDF maksimal adalah {$maxMb} MB.",
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $file = $this->file('pdf_file');

                if (! $file || ! $file->isValid() || $validator->errors()->has('pdf_file')) {
                    return;
                }

                $handle = @fopen($file->getRealPath(), 'rb');
                $header = $handle ? fread($handle, 5) : false;
                if ($handle) {
                    fclose($handle);
                }

                if ($header !== '%PDF-') {
                    $validator->errors()->add(
                        'pdf_file',
                        'Struktur file tidak dikenali sebagai dokumen PDF yang valid.'
                    );
                }
            },
        ];
    }
}