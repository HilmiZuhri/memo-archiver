<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfUploadAndExtractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_upload_digital_pdf_and_extract_text(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $pdfBytes = $this->buildValidPdfWithText('Nomor: 045/MEMO/IT/III/2026 Perihal: Uji Ekstraksi Digital');
        $uploadedFile = UploadedFile::fake()->createWithContent('memo-uji.pdf', $pdfBytes);

        $response = $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $uploadedFile,
        ]);

        $memo = Memo::first();
        $this->assertNotNull($memo);
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $memo->status);
        $this->assertSame('memo-uji.pdf', $memo->original_filename);
        Storage::disk('local')->assertExists($memo->file_path);

        $response->assertRedirect(route('memos.review', $memo));

        $this->assertDatabaseHas('memo_extractions', [
            'memo_id' => $memo->id,
        ]);
        $this->assertStringContainsString('045/MEMO/IT/III/2026', $memo->extraction->raw_text);
    }

    public function test_pdf_without_readable_text_is_marked_as_failed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        // PDF valid namun tidak berisi teks (simulasi PDF hasil scan gambar)
        $emptyTextPdf = $this->buildValidPdfWithText('');
        $uploadedFile = UploadedFile::fake()->createWithContent('scan-kosong.pdf', $emptyTextPdf);

        $response = $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $uploadedFile,
        ]);

        $memo = Memo::first();
        $this->assertNotNull($memo);
        $this->assertSame(MemoStatus::FAILED, $memo->status);
        $this->assertNotEmpty($memo->error_message);

        $response->assertRedirect(route('memos.show', $memo));
        $response->assertSessionHas('error');
    }

    public function test_corrupted_pdf_is_handled_gracefully_as_failed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $corruptPdf = UploadedFile::fake()->createWithContent('rusak.pdf', "%PDF-1.4\nINVALID_CORRUPT_BODY");

        $response = $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $corruptPdf,
        ]);

        $memo = Memo::first();
        $this->assertNotNull($memo);
        $this->assertSame(MemoStatus::FAILED, $memo->status);
        $this->assertNotEmpty($memo->error_message);

        $response->assertRedirect(route('memos.show', $memo));
    }

    public function test_fake_pdf_without_pdf_magic_header_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $fakeFile = UploadedFile::fake()->createWithContent('bukan-pdf.pdf', 'MZ_FAKE_EXECUTABLE_CONTENT');

        $response = $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors('pdf_file');
        $this->assertSame(0, Memo::count());
    }

    public function test_pdf_preview_and_download_require_authentication(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $pdfBytes = $this->buildValidPdfWithText('Nomor: 099/MEMO/SEC/III/2026 Dokumen Rahasia Internal');
        $uploadedFile = UploadedFile::fake()->createWithContent('rahasia.pdf', $pdfBytes);

        $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $uploadedFile,
        ]);

        $memo = Memo::firstOrFail();

        // Guest ditolak
        auth()->logout();
        $this->get(route('memos.file.preview', $memo))->assertRedirect(route('login'));
        $this->get(route('memos.file.download', $memo))->assertRedirect(route('login'));

        // User terotentikasi diizinkan
        $this->actingAs($user)
            ->get(route('memos.file.preview', $memo))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('memos.file.download', $memo))
            ->assertOk();
    }

    private function buildValidPdfWithText(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = $text === ''
            ? "BT\nET"
            : "BT\n/F1 12 Tf\n72 720 Td\n({$escaped}) Tj\nET";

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