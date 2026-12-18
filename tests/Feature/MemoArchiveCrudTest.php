<?php

namespace Tests\Feature;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemoArchiveCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_update_and_delete_memo(): void
    {
        $user = User::factory()->create();

        // Create
        $createResponse = $this->actingAs($user)->post(route('memos.store'), [
            'memo_number' => '100/MEMO/IT/III/2026',
            'subject' => 'Uji Pengarsipan Memo',
            'sender' => 'IT Infrastructure',
            'recipient' => 'Seluruh Staf',
            'memo_date' => '2026-03-20',
            'notes' => 'Catatan pengujian',
            'status' => MemoStatus::APPROVED->value,
        ]);

        $memo = Memo::where('memo_number', '100/MEMO/IT/III/2026')->first();
        $this->assertNotNull($memo);
        $createResponse->assertRedirect(route('memos.show', $memo));

        $this->assertDatabaseHas('activity_logs', [
            'memo_id' => $memo->id,
            'action' => 'memo.created',
        ]);

        // Update
        $updateResponse = $this->actingAs($user)->put(route('memos.update', $memo), [
            'memo_number' => '100/MEMO/IT/III/2026',
            'subject' => 'Uji Pengarsipan Memo Revisi',
            'sender' => 'IT Infrastructure',
            'recipient' => 'Kepala Divisi',
            'memo_date' => '2026-03-21',
            'notes' => 'Revisi catatan',
            'status' => MemoStatus::APPROVED->value,
        ]);

        $updateResponse->assertRedirect(route('memos.show', $memo));
        $this->assertDatabaseHas('memos', [
            'id' => $memo->id,
            'subject' => 'Uji Pengarsipan Memo Revisi',
            'recipient' => 'Kepala Divisi',
        ]);

        // Delete
        $deleteResponse = $this->actingAs($user)->delete(route('memos.destroy', $memo));
        $deleteResponse->assertRedirect(route('memos.index'));
        $this->assertDatabaseMissing('memos', ['id' => $memo->id]);
    }

    public function test_duplicate_memo_number_is_rejected(): void
    {
        $user = User::factory()->create();

        Memo::create([
            'uploaded_by' => $user->id,
            'memo_number' => '200/MEMO/HR/III/2026',
            'subject' => 'Memo Awal',
            'sender' => 'HR',
            'recipient' => 'Semua Karyawan',
            'memo_date' => '2026-03-10',
            'status' => MemoStatus::APPROVED,
        ]);

        $response = $this->actingAs($user)->post(route('memos.store'), [
            'memo_number' => '  200/MEMO/HR/III/2026  ',
            'subject' => 'Memo Ganda',
            'sender' => 'HR',
            'recipient' => 'Semua Karyawan',
            'memo_date' => '2026-03-11',
            'status' => MemoStatus::APPROVED->value,
        ]);

        $response->assertSessionHasErrors('memo_number');
        $this->assertSame(1, Memo::where('memo_number', '200/MEMO/HR/III/2026')->count());
    }
}