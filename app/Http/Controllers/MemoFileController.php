<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Models\Memo;
use App\Services\ActivityLoggerService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemoFileController extends Controller
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger,
    ) {}

    public function preview(Memo $memo): StreamedResponse
    {
        $disk = config('memo.storage_disk', 'local');

        if (! $memo->hasPdfFile() || ! Storage::disk($disk)->exists($memo->file_path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        $filename = $this->safeHeaderFilename($memo->original_filename ?? 'memo.pdf');

        return Storage::disk($disk)->response($memo->file_path, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function download(Memo $memo): StreamedResponse
    {
        $disk = config('memo.storage_disk', 'local');

        if (! $memo->hasPdfFile() || ! Storage::disk($disk)->exists($memo->file_path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        $filename = $this->safeHeaderFilename($memo->original_filename ?? 'memo.pdf');

        $this->activityLogger->log(
            ActivityAction::MEMO_DOWNLOADED,
            "Mengunduh file PDF {$filename}",
            $memo
        );

        return Storage::disk($disk)->download($memo->file_path, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeHeaderFilename(string $filename): string
    {
        $cleaned = preg_replace('/["\r\n\\\\\/]+/', '_', $filename) ?? 'memo.pdf';

        return str_ends_with(strtolower($cleaned), '.pdf') ? $cleaned : "{$cleaned}.pdf";
    }
}