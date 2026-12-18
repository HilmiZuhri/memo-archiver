<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\MemoStatus;
use App\Exceptions\PdfExtractionException;
use App\Models\Memo;
use App\Models\MemoExtraction;
use App\Services\MetadataParser\MetadataParserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class PdfTextExtractorService
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger,
        private readonly MetadataParserService $metadataParser,
    ) {}

    public function extractAndStore(Memo $memo): MemoExtraction
    {
        $disk = config('memo.storage_disk', 'local');

        if (! $memo->hasPdfFile() || ! Storage::disk($disk)->exists($memo->file_path)) {
            $this->markAsFailed($memo, 'File PDF tidak ditemukan di penyimpanan.');
            throw new PdfExtractionException('File PDF tidak ditemukan di penyimpanan.');
        }

        $memo->update([
            'status' => MemoStatus::PROCESSING,
            'error_message' => null,
        ]);

        try {
            $binaryContent = Storage::disk($disk)->get($memo->file_path);

            if ($binaryContent === null || $binaryContent === '') {
                throw new PdfExtractionException('Isi file PDF kosong dan tidak dapat dibaca.');
            }

            $parser = new Parser();
            $pdf = $parser->parseContent($binaryContent);
            $rawText = $pdf->getText();
            $normalizedText = $this->normalizeText($rawText);

            $nonWhitespaceLength = mb_strlen((string) preg_replace('/\s+/u', '', $normalizedText));
            $minLength = (int) config('memo.min_extracted_text_length', 20);

            if ($nonWhitespaceLength < $minLength) {
                throw new PdfExtractionException(
                    'Dokumen PDF tidak memiliki teks digital yang dapat dibaca (kemungkinan berupa PDF hasil scan/gambar tanpa teks).'
                );
            }

            $parsedMetadata = $this->metadataParser->parse($normalizedText);

            return DB::transaction(function () use ($memo, $normalizedText, $parsedMetadata) {
                $extraction = MemoExtraction::updateOrCreate(
                    ['memo_id' => $memo->id],
                    [
                        'raw_text' => $normalizedText,
                        'extracted_data' => $parsedMetadata->toArray(),
                        'parser_template' => $parsedMetadata->templateName,
                        'extracted_at' => now(),
                    ]
                );

                $prefill = $this->buildSafePrefill($memo, $parsedMetadata->toArray());
                $prefill['status'] = MemoStatus::NEEDS_REVIEW;
                $prefill['error_message'] = null;

                $memo->update($prefill);

                $this->activityLogger->log(
                    ActivityAction::MEMO_EXTRACTED,
                    "Ekstraksi teks & metadata ({$parsedMetadata->templateName}) selesai untuk {$memo->original_filename}",
                    $memo,
                    [
                        'text_length' => mb_strlen($normalizedText),
                        'parser_template' => $parsedMetadata->templateName,
                        'filled_fields' => $parsedMetadata->filledFieldsCount(),
                    ]
                );

                return $extraction;
            });
        } catch (PdfExtractionException $e) {
            $this->markAsFailed($memo, $e->getMessage());
            throw $e;
        } catch (\Throwable $e) {
            $friendlyMessage = $this->translateParserException($e);

            Log::warning('PDF extraction error', [
                'memo_id' => $memo->id,
                'exception' => $e->getMessage(),
            ]);

            $this->markAsFailed($memo, $friendlyMessage);
            throw new PdfExtractionException($friendlyMessage, 0, $e);
        }
    }

    public function normalizeText(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }

        $text = str_replace(["\u{00A0}", "\r\n", "\r"], [' ', "\n", "\n"], $text);

        $lines = explode("\n", $text);
        $lines = array_map(
            fn (string $line) => trim((string) preg_replace('/[ \t]+/u', ' ', $line)),
            $lines
        );

        $cleaned = implode("\n", $lines);
        $cleaned = (string) preg_replace("/\n{3,}/", "\n\n", $cleaned);

        return trim($cleaned);
    }

    /**
     * @param  array<string, string|null>  $extracted
     * @return array<string, mixed>
     */
    private function buildSafePrefill(Memo $memo, array $extracted): array
    {
        $prefill = [];

        foreach (['subject', 'sender', 'recipient', 'memo_date', 'notes'] as $field) {
            if (empty($memo->{$field}) && ! empty($extracted[$field])) {
                $prefill[$field] = $extracted[$field];
            }
        }

        // Lindungi unique constraint: hanya isi memo_number jika belum dipakai arsip lain
        if (empty($memo->memo_number) && ! empty($extracted['memo_number'])) {
            $duplicateExists = Memo::query()
                ->where('memo_number', $extracted['memo_number'])
                ->where('id', '!=', $memo->id)
                ->exists();

            if (! $duplicateExists) {
                $prefill['memo_number'] = $extracted['memo_number'];
            }
        }

        return $prefill;
    }

    private function markAsFailed(Memo $memo, string $message): void
    {
        $memo->update([
            'status' => MemoStatus::FAILED,
            'error_message' => $message,
        ]);

        $this->activityLogger->log(
            ActivityAction::MEMO_EXTRACTION_FAILED,
            "Ekstraksi teks gagal untuk " . ($memo->original_filename ?? "Memo #{$memo->id}"),
            $memo,
            ['error' => $message]
        );
    }

    private function translateParserException(\Throwable $e): string
    {
        $msg = strtolower($e->getMessage());

        if (str_contains($msg, 'password') || str_contains($msg, 'encrypt') || str_contains($msg, 'secured')) {
            return 'Dokumen PDF terproteksi kata sandi atau terenkripsi sehingga tidak dapat dibaca secara otomatis.';
        }

        return 'Dokumen PDF rusak atau menggunakan format internal yang tidak dapat dibaca oleh parser.';
    }
}