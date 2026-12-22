<?php

namespace App\Http\Controllers;

use App\Exceptions\PdfExtractionException;
use App\Http\Requests\StoreMemoUploadRequest;
use App\Models\Memo;
use App\Services\MemoUploadService;
use App\Services\PdfTextExtractorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemoUploadController extends Controller
{
    public function __construct(
        private readonly MemoUploadService $uploadService,
        private readonly PdfTextExtractorService $extractorService,
    ) {}

    public function create(): View
    {
        return view('memos.upload', [
            'maxFileSizeKb' => (int) config('memo.max_file_size_kb', 10240),
        ]);
    }

    public function store(StoreMemoUploadRequest $request): RedirectResponse
    {
        $memo = $this->uploadService->storeUploadedPdf($request->file('pdf_file'));

        try {
            $this->extractorService->extractAndStore($memo);

            return redirect()
                ->route('memos.review', $memo)
                ->with('success', 'Dokumen PDF berhasil diunggah dan diekstrak. Silakan periksa dan setujui metadata di bawah ini.');
        } catch (PdfExtractionException $e) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('error', "File PDF tersimpan, namun ekstraksi teks gagal: {$e->getMessage()}");
        }
    }

    public function reextract(Memo $memo): RedirectResponse
    {
        if (! $memo->hasPdfFile()) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('error', 'Memo ini dibuat secara manual dan tidak memiliki lampiran file PDF.');
        }

        try {
            $this->extractorService->extractAndStore($memo);

            return redirect()
                ->route('memos.review', $memo)
                ->with('success', 'Ekstraksi ulang berhasil. Silakan periksa metadata hasil ekstraksi.');
        } catch (PdfExtractionException $e) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('error', "Ekstraksi ulang gagal: {$e->getMessage()}");
        }
    }
}