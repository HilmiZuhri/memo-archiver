<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\MemoStatus;
use App\Models\Memo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MemoService
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createManualMemo(array $data): Memo
    {
        return DB::transaction(function () use ($data) {
            $status = MemoStatus::from($data['status'] ?? MemoStatus::APPROVED->value);
            $isApproved = $status === MemoStatus::APPROVED;

            $memo = Memo::create([
                'uploaded_by' => Auth::id(),
                'memo_number' => $this->normalizeMemoNumber($data['memo_number'] ?? null),
                'subject' => trim((string) $data['subject']),
                'sender' => trim((string) $data['sender']),
                'recipient' => trim((string) $data['recipient']),
                'memo_date' => $data['memo_date'],
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'status' => $status,
                'approved_by' => $isApproved ? Auth::id() : null,
                'approved_at' => $isApproved ? now() : null,
            ]);

            $this->activityLogger->log(
                ActivityAction::MEMO_CREATED,
                "Menambahkan arsip memo {$memo->memo_number} ({$memo->subject})",
                $memo,
                ['status' => $status->value]
            );

            return $memo;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMemo(Memo $memo, array $data): Memo
    {
        return DB::transaction(function () use ($memo, $data) {
            $original = $memo->only(['memo_number', 'subject', 'sender', 'recipient', 'memo_date', 'status']);
            $status = MemoStatus::from($data['status']);

            $updatePayload = [
                'memo_number' => $this->normalizeMemoNumber($data['memo_number'] ?? null),
                'subject' => trim((string) $data['subject']),
                'sender' => trim((string) $data['sender']),
                'recipient' => trim((string) $data['recipient']),
                'memo_date' => $data['memo_date'],
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'status' => $status,
            ];

            if ($status === MemoStatus::APPROVED && $memo->approved_at === null) {
                $updatePayload['approved_by'] = Auth::id();
                $updatePayload['approved_at'] = now();
            }

            $memo->update($updatePayload);

            $this->activityLogger->log(
                ActivityAction::MEMO_UPDATED,
                "Memperbarui metadata memo " . ($memo->memo_number ?? "#{$memo->id}"),
                $memo,
                [
                    'before' => $original,
                    'after' => $memo->only(['memo_number', 'subject', 'sender', 'recipient', 'memo_date', 'status']),
                ]
            );

            return $memo;
        });
    }

    public function deleteMemo(Memo $memo): void
    {
        $filePath = $memo->file_path;
        $label = $memo->memo_number ?? ($memo->original_filename ?? "#{$memo->id}");

        DB::transaction(function () use ($memo, $label) {
            $this->activityLogger->log(
                ActivityAction::MEMO_DELETED,
                "Menghapus arsip memo {$label}",
                $memo,
                [
                    'memo_number' => $memo->memo_number,
                    'subject' => $memo->subject,
                ]
            );

            $memo->delete();
        });

        // Hapus file fisik setelah transaksi DB sukses agar tidak terjadi orphan state jika rollback
        $disk = config('memo.storage_disk', 'local');

        if (! empty($filePath) && Storage::disk($disk)->exists($filePath)) {
            Storage::disk($disk)->delete($filePath);
        }
    }

    public function normalizeMemoNumber(?string $memoNumber): ?string
    {
        if ($memoNumber === null) {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', trim($memoNumber));

        return $normalized === '' ? null : $normalized;
    }
}