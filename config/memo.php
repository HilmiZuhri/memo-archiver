<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Disk Penyimpanan Dokumen Memo
    |--------------------------------------------------------------------------
    | Default menggunakan 'local' (storage/app/private) agar tidak dapat
    | diakses langsung melalui URL publik. Dapat diganti ke 's3' saat produksi.
    */
    'storage_disk' => env('MEMO_STORAGE_DISK', 'local'),

    'storage_directory' => 'memos',

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran Maksimal PDF (dalam Kilobytes)
    |--------------------------------------------------------------------------
    | Default: 10240 KB (10 MB)
    */
    'max_file_size_kb' => (int) env('MEMO_MAX_FILE_SIZE_KB', 10240),

    /*
    |--------------------------------------------------------------------------
    | Panjang Minimal Teks Hasil Ekstraksi (karakter non-spasi)
    |--------------------------------------------------------------------------
    | Digunakan untuk mendeteksi PDF hasil scan gambar yang tidak memiliki teks.
    */
    'min_extracted_text_length' => 20,
];