<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\ActivityLog;
use App\Models\Memo;
use App\Models\MemoExtraction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_memo_archiving_lifecycle_from_upload_to_delete(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        // 1. Upload & Ekstraksi PDF Digital
        $pdfBytes = $this->buildMultiLinePdf([
            'MEMO',
            'Tanggal : 05-01-2026',
            'Nomor : M-06/521/2026',
            'Hal : Penyampaian Hasil Patroli 5R Perkantoran',
            'Dari : Quality Management',
            'Kepada : Seluruh Kepala Divisi',
        ]);

        $file = UploadedFile::fake()->createWithContent('patroli-5r.pdf', $pdfBytes);

        $uploadResp = $this->actingAs($user)->post(route('memos.upload.store'), [
            'pdf_file' => $file,
        ]);

        $memo = Memo::firstOrFail();
        $filePath = $memo->file_path;
        $uploadResp->assertRedirect(route('memos.review', $memo));
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $memo->status);
        Storage::disk('local')->assertExists($filePath);

        // 2. Security headers & PDF preview
        $previewResp = $this->actingAs($user)->get(route('memos.file.preview', $memo));
        $previewResp->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 3. Review & Approve
        $this->actingAs($user)
            ->post(route('memos.approve', $memo), [
                'memo_number' => 'M-06/521/2026',
                'subject' => 'Penyampaian Hasil Patroli 5R Perkantoran',
                'sender' => 'Quality Management & SHE',
                'recipient' => 'Seluruh Kepala Divisi',
                'memo_date' => '2026-01-05',
                'notes' => 'Verifikasi selesai.',
            ])
            ->assertRedirect(route('memos.show', $memo));

        $memo->refresh();
        $this->assertSame(MemoStatus::APPROVED, $memo->status);

        // 4. Dashboard KPI mencerminkan arsip approved
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Berhasil Diarsipkan');

        // 5. Pencarian & Export XLSX
        $this->actingAs($user)
            ->get(route('memos.index', ['q' => 'Patroli 5R']))
            ->assertOk()
            ->assertSee('M-06/521/2026');

        $exportResp = $this->actingAs($user)
            ->get(route('memos.export', ['format' => 'xlsx', 'status' => 'approved']));
        $exportResp->assertOk();
        @unlink($exportResp->baseResponse->getFile()->getPathname());

        // 6. Filter Activity Logs
        $this->actingAs($user)
            ->get(route('activity-logs.index', ['action' => 'memo.approved']))
            ->assertOk()
            ->assertSee('M-06/521/2026');

        // 7. Hapus arsip: file fisik & memo_extractions ikut terhapus, activity_logs tetap tersimpan
        $this->actingAs($user)
            ->delete(route('memos.destroy', $memo))
            ->assertRedirect(route('memos.index'));

        $this->assertDatabaseMissing('memos', ['id' => $memo->id]);
        $this->assertSame(0, MemoExtraction::where('memo_id', $memo->id)->count());
        $this->assertGreaterThan(0, ActivityLog::where('action', 'memo.deleted')->count());
        Storage::disk('local')->assertMissing($filePath);

        // 8. Nomor memo yang telah dihapus dapat diarsipkan ulang tanpa bentrok UNIQUE
        $this->actingAs($user)->post(route('memos.store'), [
            'memo_number' => 'M-06/521/2026',
            'subject' => 'Arsip Ulang Setelah Dihapus',
            'sender' => 'Quality Management',
            'recipient' => 'Seluruh Kepala Divisi',
            'memo_date' => '2026-01-05',
            'status' => MemoStatus::APPROVED->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('memos', ['memo_number' => 'M-06/521/2026']);
    }

    public function test_unauthenticated_users_cannot_access_protected_endpoints(): void
    {
        $this->get(route('memos.export', ['format' => 'csv']))->assertRedirect(route('login'));
        $this->get(route('memos.check-duplicate', ['memo_number' => 'X']))->assertRedirect(route('login'));
        $this->get(route('settings.index'))->assertRedirect(route('login'));
        $this->get(route('activity-logs.index'))->assertRedirect(route('login'));
    }

    public function test_invalid_export_format_and_settings_validation(): void
    {
        $user = User::factory()->create();

        // Format selain xlsx/csv ditolak 404
        $this->actingAs($user)
            ->get('/memos/export/exe')
            ->assertNotFound();

        // Kolom tidak dikenal ditolak
        $this->actingAs($user)
            ->put(route('settings.export-columns.update'), [
                'columns' => [
                    'password' => ['enabled' => '1', 'label' => 'Rahasia', 'order' => 1],
                ],
            ])
            ->assertSessionHasErrors('columns');

        // 0 kolom aktif ditolak
        $this->actingAs($user)
            ->put(route('settings.export-columns.update'), [
                'columns' => [
                    'memo_number' => ['label' => 'Nomor Memo', 'order' => 1],
                ],
            ])
            ->assertSessionHasErrors('columns');
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'staff@memo-archive.local']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'email' => 'staff@memo-archive.local',
                'password' => 'salah-password',
            ])->assertRedirect();
        }

        $this->post(route('login.attempt'), [
            'email' => 'staff@memo-archive.local',
            'password' => 'salah-password',
        ])->assertStatus(429);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildMultiLinePdf(array $lines): string
    {
        $commands = ['BT', '/F1 12 Tf', '72 740 Td', '16 TL'];
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $commands[] = $index === 0 ? "({$escaped}) Tj" : "T* ({$escaped}) Tj";
        }
        $commands[] = 'ET';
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
        $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}