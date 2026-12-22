<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\MemoExtraction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemoReviewAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_page_prefills_duplicate_number_from_extracted_data_and_warns(): void
    {
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '777/MEMO/FIN/III/2026',
            'subject' => 'Arsip Lama',
            'sender' => 'Finance',
            'recipient' => 'Direksi',
            'memo_date' => '2026-03-01',
            'status' => MemoStatus::APPROVED,
        ]);

        $pendingMemo = Memo::create([
            'uploaded_by' => $user->id,
            'original_filename' => 'duplikat.pdf',
            'memo_number' => null,
            'subject' => 'Arsip Baru',
            'status' => MemoStatus::NEEDS_REVIEW,
        ]);

        MemoExtraction::create([
            'memo_id' => $pendingMemo->id,
            'raw_text' => 'Nomor: 777/MEMO/FIN/III/2026',
            'extracted_data' => [
                'memo_number' => '777/MEMO/FIN/III/2026',
                'subject' => 'Arsip Baru',
                'sender' => 'Finance',
                'recipient' => 'Direksi',
                'memo_date' => '2026-03-01',
                'notes' => null,
            ],
            'parser_template' => 'standard_label',
            'extracted_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('memos.review', $pendingMemo));

        $response->assertOk();
        $response->assertSee('777/MEMO/FIN/III/2026');
        $response->assertSee('Nomor memo duplikat terdeteksi!');
    }

    public function test_duplicate_check_endpoint_detects_conflicts_and_ignores_self(): void
    {
        $user = User::factory()->create();

        $memo = Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '888/MEMO/IT/III/2026',
            'subject' => 'Memo IT',
            'sender' => 'IT',
            'recipient' => 'All',
            'memo_date' => '2026-03-15',
            'status' => MemoStatus::APPROVED,
        ]);

        $otherMemo = Memo::create([
            'uploaded_by' => $user->id,
            'status' => MemoStatus::NEEDS_REVIEW,
        ]);

        // Terdeteksi duplikat terhadap memo lain
        $this->actingAs($user)
            ->getJson(route('memos.check-duplicate', [
                'memo_number' => '  888/MEMO/IT/III/2026  ',
                'ignore_id' => $otherMemo->id,
            ]))
            ->assertOk()
            ->assertJson(['exists' => true]);

        // Mengabaikan dirinya sendiri -> bukan duplikat
        $this->actingAs($user)
            ->getJson(route('memos.check-duplicate', [
                'memo_number' => '888/MEMO/IT/III/2026',
                'ignore_id' => $memo->id,
            ]))
            ->assertOk()
            ->assertJson(['exists' => false]);
    }

    public function test_user_can_save_draft_and_later_approve_memo(): void
    {
        $user = User::factory()->create();

        $memo = Memo::create([
            'uploaded_by' => $user->id,
            'original_filename' => 'memo-scan.pdf',
            'status' => MemoStatus::FAILED,
            'error_message' => 'PDF scan tanpa teks.',
        ]);

        // Simpan draft belum lengkap
        $this->actingAs($user)
            ->patch(route('memos.review.draft', $memo), [
                'memo_number' => '901/MEMO/GA/III/2026',
                'subject' => 'Draft Memo Scan',
            ])
            ->assertRedirect(route('memos.review', $memo));

        $memo->refresh();
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $memo->status);
        $this->assertSame('901/MEMO/GA/III/2026', $memo->memo_number);

        // Setujui arsip lengkap
        $this->actingAs($user)
            ->post(route('memos.approve', $memo), [
                'memo_number' => '901/MEMO/GA/III/2026',
                'subject' => 'Memo Scan Final',
                'sender' => 'General Affairs',
                'recipient' => 'Seluruh Divisi',
                'memo_date' => '2026-03-25',
                'notes' => 'Diinput manual dari hasil scan.',
            ])
            ->assertRedirect(route('memos.show', $memo));

        $memo->refresh();
        $this->assertSame(MemoStatus::APPROVED, $memo->status);
        $this->assertSame($user->id, $memo->approved_by);
        $this->assertNotNull($memo->approved_at);
        $this->assertNull($memo->error_message);

        $this->assertDatabaseHas('activity_logs', [
            'memo_id' => $memo->id,
            'action' => 'memo.approved',
        ]);
    }

    public function test_approval_rejects_duplicate_memo_number(): void
    {
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '950/MEMO/HR/III/2026',
            'subject' => 'Existing',
            'sender' => 'HR',
            'recipient' => 'All',
            'memo_date' => '2026-03-01',
            'status' => MemoStatus::APPROVED,
        ]);

        $pending = Memo::create([
            'uploaded_by' => $user->id,
            'status' => MemoStatus::NEEDS_REVIEW,
        ]);

        $this->actingAs($user)
            ->post(route('memos.approve', $pending), [
                'memo_number' => ' 950/MEMO/HR/III/2026 ',
                'subject' => 'Duplicate Attempt',
                'sender' => 'HR',
                'recipient' => 'All',
                'memo_date' => '2026-03-02',
            ])
            ->assertSessionHasErrors('memo_number');

        $pending->refresh();
        $this->assertSame(MemoStatus::NEEDS_REVIEW, $pending->status);
    }

    public function test_approved_memo_review_route_redirects_to_detail_page(): void
    {
        $user = User::factory()->create();

        $approved = Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '999/MEMO/DIR/III/2026',
            'subject' => 'Sudah Diarsipkan',
            'sender' => 'Direksi',
            'recipient' => 'All',
            'memo_date' => '2026-03-10',
            'status' => MemoStatus::APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('memos.review', $approved))
            ->assertRedirect(route('memos.show', $approved));
    }
}