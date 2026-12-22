<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\TestCase;

class MemoSearchAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_filters_return_matching_memos_only(): void
    {
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => 'M-01/HR/2026',
            'subject' => 'Kebijakan Cuti Tahunan',
            'sender' => 'Human Resources',
            'recipient' => 'Seluruh Karyawan',
            'memo_date' => '2026-01-15',
            'status' => MemoStatus::APPROVED,
        ]);

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => 'M-02/IT/2026',
            'subject' => 'Pemeliharaan Jaringan',
            'sender' => 'IT Division',
            'recipient' => 'Direksi',
            'memo_date' => '2026-03-20',
            'status' => MemoStatus::NEEDS_REVIEW,
        ]);

        // Keyword umum
        $this->actingAs($user)
            ->get(route('memos.index', ['q' => 'Cuti']))
            ->assertOk()
            ->assertSee('M-01/HR/2026')
            ->assertDontSee('M-02/IT/2026');

        // Filter rentang tanggal + status
        $this->actingAs($user)
            ->get(route('memos.index', [
                'date_from' => '2026-03-01',
                'date_to' => '2026-03-31',
                'status' => MemoStatus::NEEDS_REVIEW->value,
            ]))
            ->assertOk()
            ->assertSee('M-02/IT/2026')
            ->assertDontSee('M-01/HR/2026');

        // Filter pengirim
        $this->actingAs($user)
            ->get(route('memos.index', ['sender' => 'Human']))
            ->assertOk()
            ->assertSee('M-01/HR/2026')
            ->assertDontSee('M-02/IT/2026');
    }

    public function test_custom_export_settings_apply_to_xlsx_and_csv_exports(): void
    {
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => 'M-10/QM/2026',
            'subject' => 'Hasil Patroli 5R',
            'sender' => 'Quality Management',
            'recipient' => 'Semua Divisi',
            'memo_date' => '2026-01-05',
            'notes' => '=SUM(A1:A2)', // Simulasi CSV formula injection
            'status' => MemoStatus::APPROVED,
        ]);

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => 'M-11/FIN/2026',
            'subject' => 'Memo Yang Harus Terfilter',
            'sender' => 'Finance',
            'recipient' => 'Unit',
            'memo_date' => '2026-02-10',
            'status' => MemoStatus::NEEDS_REVIEW,
        ]);

        // Kustomisasi urutan & nama header kolom
        $this->actingAs($user)
            ->put(route('settings.export-columns.update'), [
                'columns' => [
                    'memo_date' => ['enabled' => '1', 'label' => 'Tgl Surat', 'order' => 1],
                    'memo_number' => ['enabled' => '1', 'label' => 'No. Surat', 'order' => 2],
                    'notes' => ['enabled' => '1', 'label' => 'Catatan', 'order' => 3],
                    'subject' => ['label' => 'Perihal', 'order' => 4],
                    'sender' => ['label' => 'Pengirim', 'order' => 5],
                    'recipient' => ['label' => 'Penerima', 'order' => 6],
                    'status' => ['label' => 'Status', 'order' => 7],
                    'approved_at' => ['label' => 'Tgl Arsip', 'order' => 8],
                    'original_filename' => ['label' => 'File', 'order' => 9],
                    'uploader' => ['label' => 'Uploader', 'order' => 10],
                    'approver' => ['label' => 'Approver', 'order' => 11],
                ],
            ])
            ->assertRedirect(route('settings.index'));

        // Uji Export CSV (terfilter hanya approved + proteksi formula injection)
        $csvResponse = $this->actingAs($user)
            ->get(route('memos.export', ['format' => 'csv', 'status' => 'approved']));

        $csvResponse->assertOk();
        $csvPath = $csvResponse->baseResponse->getFile()->getPathname();
        $csvContent = file_get_contents($csvPath);
        @unlink($csvPath);

        $this->assertStringContainsString('Tgl Surat', $csvContent);
        $this->assertStringContainsString('No. Surat', $csvContent);
        $this->assertStringContainsString('M-10/QM/2026', $csvContent);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csvContent);
        $this->assertStringNotContainsString('M-11/FIN/2026', $csvContent);

        // Uji Export XLSX
        $xlsxResponse = $this->actingAs($user)
            ->get(route('memos.export', ['format' => 'xlsx', 'status' => 'approved']));

        $xlsxResponse->assertOk();
        $xlsxPath = $xlsxResponse->baseResponse->getFile()->getPathname();

        $reader = new XlsxReader();
        $reader->open($xlsxPath);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        @unlink($xlsxPath);

        $this->assertSame(['Tgl Surat', 'No. Surat', 'Catatan'], $rows[0]);
        $this->assertSame('2026-01-05', $rows[1][0]);
        $this->assertSame('M-10/QM/2026', $rows[1][1]);

        // Pastikan aktivitas export tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'memo.exported',
        ]);
    }
}