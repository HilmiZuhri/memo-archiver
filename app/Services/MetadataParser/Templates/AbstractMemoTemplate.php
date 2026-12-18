<?php

namespace App\Services\MetadataParser\Templates;

use App\Services\MetadataParser\Contracts\MemoParserTemplateInterface;
use App\Services\MetadataParser\IndonesianDateParser;

abstract class AbstractMemoTemplate implements MemoParserTemplateInterface
{
    /**
     * Daftar seluruh label yang menjadi penanda batas antar-field.
     *
     * @var array<int, string>
     */
    protected const BOUNDARY_LABELS = [
        'Nomor Memo',
        'No\.?\s*Memo',
        'Nomor Surat',
        'Nomor',
        'No\.?',
        'Memo No\.?',
        'Memo Number',
        'Tanggal Memo',
        'Tgl\.?\s*Memo',
        'Tanggal',
        'Tgl\.?',
        'Date',
        'Pengirim',
        'Dari',
        'From',
        'Penerima',
        'Ditujukan Kepada',
        'Kepada Yth\.?',
        'Kepada',
        'Yth\.?',
        'To',
        'Perihal',
        'Hal',
        'Tentang',
        'Subject',
        'Keterangan',
        'Catatan',
        'Notes?',
        'Lampiran',
        'Tembusan',
        'Sifat',
    ];

    /**
     * Baris yang menandai masuk ke isi/salam penutup surat sehingga
     * ekstraksi multi-line tidak menyerap paragraf isi memo.
     *
     * @var array<int, string>
     */
    protected const BODY_START_MARKERS = [
        'dengan hormat',
        'bersama ini',
        'sehubungan dengan',
        'assalamu',
        'selamat pagi',
        'selamat siang',
        'selamat sore',
        'hormat kami',
        'menindaklanjuti',
    ];

    public function __construct(
        protected readonly IndonesianDateParser $dateParser,
    ) {}

    /**
     * Mengekstrak nilai field berdasarkan daftar alias label.
     *
     * @param  array<int, string>  $labelPatterns
     */
    protected function extractField(
        string $text,
        array $labelPatterns,
        bool $allowMultiline = false,
        int $maxContinuationLines = 2,
    ): ?string {
        $lines = explode("\n", $text);
        $boundaryGroup = implode('|', self::BOUNDARY_LABELS);
        $targetGroup = implode('|', $labelPatterns);

        // Regex mencari label di awal baris atau di tengah baris (inline)
        $labelRegex = '/(?:^|\s)(?:' . $targetGroup . ')\s*[:=\-]\s*(.+)$/iu';

        $lineCount = count($lines);
        for ($i = 0; $i < $lineCount; $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            if (! preg_match($labelRegex, $line, $matches)) {
                continue;
            }

            $rawValue = trim($matches[1]);

            // Potong jika ada label lain pada baris yang sama (kasus inline multi-kolom)
            $inlineSplitRegex = '/\s+(?=(?:' . $boundaryGroup . ')\s*[:=\-])/iu';
            $parts = preg_split($inlineSplitRegex, $rawValue, 2);
            $value = trim((string) ($parts[0] ?? ''));

            // Jika nilai berada pada baris yang sama dan ada kelanjutan di baris berikutnya
            $hasInlineNextLabel = isset($parts[1]);
            if ($allowMultiline && ! $hasInlineNextLabel) {
                $consumed = 0;
                for ($j = $i + 1; $j < $lineCount && $consumed < $maxContinuationLines; $j++) {
                    $nextLine = trim($lines[$j]);

                    if ($nextLine === '' || $this->startsWithBoundaryLabel($nextLine, $boundaryGroup) || $this->looksLikeBodyStart($nextLine)) {
                        break;
                    }

                    $value = trim($value . ' ' . $nextLine);
                    $consumed++;
                }
            }

            $value = $this->cleanValue($value);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    protected function startsWithBoundaryLabel(string $line, string $boundaryGroup): bool
    {
        return (bool) preg_match('/^(?:' . $boundaryGroup . ')\s*[:=\-]/iu', $line);
    }

    protected function looksLikeBodyStart(string $line): bool
    {
        $lower = mb_strtolower($line);

        foreach (self::BODY_START_MARKERS as $marker) {
            if (str_starts_with($lower, $marker)) {
                return true;
            }
        }

        return (bool) preg_match('/^[-_=]{3,}$/', $line);
    }

    protected function cleanValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim((string) preg_replace('/\s+/u', ' ', $value));
        $cleaned = trim($cleaned, " \t\n\r\0\x0B");

        if ($cleaned === '' || in_array($cleaned, ['-', '—', 'N/A', 'n/a'], true)) {
            return null;
        }

        return $cleaned;
    }

    protected function sanitizeMemoNumber(?string $value): ?string
    {
        $cleaned = $this->cleanValue($value);
        if ($cleaned === null) {
            return null;
        }

        return mb_substr($cleaned, 0, 100);
    }

    protected function limitLength(?string $value, int $max): ?string
    {
        $cleaned = $this->cleanValue($value);
        if ($cleaned === null) {
            return null;
        }

        return mb_substr($cleaned, 0, $max);
    }
}