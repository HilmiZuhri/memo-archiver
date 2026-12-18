<?php

namespace App\Services\MetadataParser;

class IndonesianDateParser
{
    /**
     * @var array<string, int>
     */
    private const MONTH_MAP = [
        // Bahasa Indonesia (penuh & singkatan umum)
        'januari' => 1, 'jan' => 1,
        'februari' => 2, 'feb' => 2, 'pebruari' => 2,
        'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5,
        'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7,
        'agustus' => 8, 'agu' => 8, 'ags' => 8, 'agst' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10,
        'november' => 11, 'nov' => 11, 'nopember' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12,

        // Bahasa Inggris
        'january' => 1,
        'february' => 2,
        'march' => 3,
        'may' => 5,
        'june' => 6,
        'july' => 7,
        'august' => 8, 'aug' => 8,
        'october' => 10, 'oct' => 10,
        'december' => 12, 'dec' => 12,
    ];

    /**
     * Mengembalikan tanggal terformat 'Y-m-d' atau null jika tidak dapat diparse/tidak valid.
     */
    public function parse(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim($value);
        if ($cleaned === '') {
            return null;
        }

        // Hapus prefix nama kota opsional, misal "Jakarta, 12 Maret 2026"
        if (preg_match('/^[A-Za-z\.\s]{2,35},\s*(.+)$/u', $cleaned, $cityMatch)) {
            $cleaned = trim($cityMatch[1]);
        }

        // 1. Format ISO: YYYY-MM-DD atau YYYY/MM/DD
        if (preg_match('/\b(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\b/', $cleaned, $m)) {
            return $this->formatValidDate((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        // 2. Format Indonesia numerik: DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY
        if (preg_match('/\b(\d{1,2})[-\/\.](\d{1,2})[-\/\.](\d{4})\b/', $cleaned, $m)) {
            return $this->formatValidDate((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // 3. Format teks bulan: DD NamaBulan YYYY (misal "12 Maret 2026" atau "5 Ags 2026")
        if (preg_match('/\b(\d{1,2})\s+([A-Za-z]+)\.?\s+(\d{4})\b/u', $cleaned, $m)) {
            $monthKey = strtolower($m[2]);
            if (isset(self::MONTH_MAP[$monthKey])) {
                return $this->formatValidDate((int) $m[3], self::MONTH_MAP[$monthKey], (int) $m[1]);
            }
        }

        return null;
    }

    private function formatValidDate(int $year, int $month, int $day): ?string
    {
        if ($year < 1990 || $year > 2100) {
            return null;
        }

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}