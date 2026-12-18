<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MetadataExtractionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_pdf_metadata_is_parsed_and_prefilled(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $pdfBytes = $this->buildMultiLinePdf([
            'MEMO INTERNAL',
            'Nomor : 301/MEMO/IT/III/2026',
            'Tanggal : 22 Maret 2026',
            'Dari : Divisi IT',
            'Kepada : Seluruh Karyawan',
            'Perihal : Maintenance Server Akhir Pekan',
            'Catatan : Sistem offline pukul 22.00 WIB',
        ]);

        $file = UploadedFile::fake()->createWithContent('memo-it.pdf', $pdfBytes);

        $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $file,
        ])->assertRedirect();

        $memo = Memo::firstOrFail();
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $memo->status);
        $this->assertSame('301/MEMO/IT/III/2026', $memo->memo_number);
        $this->assertSame('2026-03-22', $memo->memo_date?->format('Y-m-d'));
        $this->assertSame('Divisi IT', $memo->sender);
        $this->assertSame('Seluruh Karyawan', $memo->recipient);
        $this->assertSame('Maintenance Server Akhir Pekan', $memo->subject);
        $this->assertSame('Sistem offline pukul 22.00 WIB', $memo->notes);

        $this->assertSame('corporate_header', $memo->extraction->parser_template);
        $this->assertSame('301/MEMO/IT/III/2026', $memo->extraction->extracted_data['memo_number']);
    }

    public function test_duplicate_extracted_memo_number_does_not_crash_upload(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '555/MEMO/GA/III/2026',
            'subject' => 'Memo Yang Sudah Ada',
            'sender' => 'GA',
            'recipient' => 'Semua Staff',
            'memo_date' => '2026-03-01',
            'status' => MemoStatus::APPROVED,
        ]);

        $pdfBytes = $this->buildMultiLinePdf([
            'Nomor : 555/MEMO/GA/III/2026',
            'Tanggal : 01 Maret 2026',
            'Dari : GA',
            'Kepada : Semua Staff',
            'Perihal : Memo Yang Sudah Ada',
        ]);

        $file = UploadedFile::fake()->createWithContent('memo-duplikat.pdf', $pdfBytes);

        $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $file,
        ])->assertRedirect();

        $uploadedMemo = Memo::where('original_filename', 'memo-duplikat.pdf')->firstOrFail();

        // Tidak memicu SQL duplicate error; nomor tetap null di tabel memos tapi tersimpan di extracted_data
        $this->assertNull($uploadedMemo->memo_number);
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $uploadedMemo->status);
        $this->assertSame('555/MEMO/GA/III/2026', $uploadedMemo->extraction->extracted_data['memo_number']);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildMultiLinePdf(array $lines): string
    {
        $commands = ["BT", "/F1 12 Tf", "72 740 Td", "16 TL"];
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $commands[] = $index === 0 ? "({$escaped}) Tj" : "T* ({$escaped}) Tj";
        }
        $commands[] = "ET";
        $stream = implode("\n", $commands);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}