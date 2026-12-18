<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\MemoStatus;
use App\Models\Memo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MemoUploadService
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger,
    ) {}

    public function storeUploadedPdf(UploadedFile $file): Memo
    {
        $disk = config('memo.storage_disk', 'local');
        $baseDir = trim((string) config('memo.storage_directory', 'memos'), '/');
        $subDir = $baseDir . '/' . now()->format('Y/m');
        $safeFilename = Str::uuid()->toString() . '.pdf';

        $fileHash = hash_file('sha256', $file->getRealPath()) ?: null;
        $fileSize = (int) $file->getSize();
        $originalName = $this->sanitizeOriginalFilename($file->getClientOriginalName());

        $storedPath = Storage::disk($disk)->putFileAs($subDir, $file, $safeFilename);

        if ($storedPath === false) {
            throw new RuntimeException('Gagal menyimpan file PDF ke penyimpanan.');
        }

        try {
            return DB::transaction(function () use ($originalName, $storedPath, $fileSize, $fileHash) {
                $memo = Memo::create([
                    'uploaded_by' => Auth::id(),
                    'original_filename' => $originalName,
                    'file_path' => $storedPath,
                    'file_size' => $fileSize,
                    'file_hash' => $fileHash,
                    'status' => MemoStatus::UPLOADED,
                ]);

                $this->activityLogger->log(
                    ActivityAction::MEMO_UPLOADED,
                    "Mengunggah dokumen PDF {$originalName}",
                    $memo,
                    [
                        'original_filename' => $originalName,
                        'file_size' => $fileSize,
                        'file_hash' => $fileHash,
                    ]
                );

                return $memo;
            });
        } catch (\Throwable $e) {
            // Bersihkan file jika transaksi DB gagal agar tidak ada file yatim
            Storage::disk($disk)->delete($storedPath);
            throw $e;
        }
    }

    private function sanitizeOriginalFilename(string $filename): string
    {
        $basename = basename($filename);
        $cleaned = preg_replace('/[^\w\s\.\-\(\)]+/u', '_', $basename);

        return mb_substr(trim((string) $cleaned) ?: 'memo.pdf', 0, 255);
    }
}