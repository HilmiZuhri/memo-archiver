<?php

namespace Tests\Unit;

use App\Services\MetadataParser\MetadataParserService;
use PHPUnit\Framework\TestCase;

class MetadataParserServiceTest extends TestCase
{
    private MetadataParserService $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new MetadataParserService();
    }

    public function test_it_parses_standard_indonesian_memo_with_multiline_subject(): void
    {
        $text = <<<TEXT
MEMO INTERNAL
Nomor : 012/MEMO/HR/III/2026
Tanggal : 25 Maret 2026
Kepada : Seluruh Kepala Departemen
Dari : Human Resources Department
Perihal : Pemberitahuan Jadwal Evaluasi Kinerja
Karyawan Semester I Tahun 2026
Keterangan : Harap mengisi formulir sebelum 10 April 2026.

Dengan hormat,
Bersama ini kami sampaikan jadwal evaluasi kinerja tahunan.
TEXT;

        $result = $this->parser->parse($text);

        $this->assertSame('corporate_header', $result->templateName);
        $this->assertSame('012/MEMO/HR/III/2026', $result->memoNumber);
        $this->assertSame('2026-03-25', $result->memoDate);
        $this->assertSame('Seluruh Kepala Departemen', $result->recipient);
        $this->assertSame('Human Resources Department', $result->sender);
        $this->assertSame('Pemberitahuan Jadwal Evaluasi Kinerja Karyawan Semester I Tahun 2026', $result->subject);
        $this->assertSame('Harap mengisi formulir sebelum 10 April 2026.', $result->notes);
    }

    public function test_it_parses_corporate_header_with_dateline_and_yth_without_colon(): void
    {
        $text = <<<TEXT
MEMORANDUM
Jakarta, 14 Februari 2026
No. Memo - 088/DIR/II/2026
Kepada Yth. Direktur Operasional
Pengirim : Sekretaris Perusahaan
Hal : Laporan Kepatuhan Triwulan I

Dengan hormat,
Terlampir ringkasan laporan kepatuhan.
TEXT;

        $result = $this->parser->parse($text);

        $this->assertSame('corporate_header', $result->templateName);
        $this->assertSame('088/DIR/II/2026', $result->memoNumber);
        $this->assertSame('2026-02-14', $result->memoDate);
        $this->assertSame('Direktur Operasional', $result->recipient);
        $this->assertSame('Sekretaris Perusahaan', $result->sender);
        $this->assertSame('Laporan Kepatuhan Triwulan I', $result->subject);
        $this->assertNull($result->notes);
    }

    public function test_it_parses_english_bilingual_memo_format(): void
    {
        $text = <<<TEXT
From: Finance Division
To: All Branch Managers
Date: 05/03/2026
Memo No: FIN-2026-033
Subject: Q1 Budget Adjustment Policy
Notes: Effective immediately.
TEXT;

        $result = $this->parser->parse($text);

        $this->assertSame('standard_label', $result->templateName);
        $this->assertSame('FIN-2026-033', $result->memoNumber);
        $this->assertSame('2026-03-05', $result->memoDate);
        $this->assertSame('Finance Division', $result->sender);
        $this->assertSame('All Branch Managers', $result->recipient);
        $this->assertSame('Q1 Budget Adjustment Policy', $result->subject);
        $this->assertSame('Effective immediately.', $result->notes);
    }

    public function test_it_leaves_missing_fields_as_null_without_fabricating_values(): void
    {
        $text = <<<TEXT
Dokumen pengumuman internal tanpa label terstruktur.
Rapat koordinasi akan diadakan minggu depan di ruang meeting utama.
TEXT;

        $result = $this->parser->parse($text);

        $this->assertNull($result->memoNumber);
        $this->assertNull($result->subject);
        $this->assertNull($result->sender);
        $this->assertNull($result->recipient);
        $this->assertNull($result->memoDate);
        $this->assertNull($result->notes);
        $this->assertSame(0, $result->filledFieldsCount());
    }
}