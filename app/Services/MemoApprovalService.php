<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\MemoStatus;
use App\Models\Memo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemoApprovalService
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger,
        private readonly MemoService $memoService,
    ) {}

    public function findDuplicateByMemoNumber(?string $memoNumber, ?int $ignoreMemoId = null): ?Memo
    {
        $normalized = $this->memoService->normalizeMemoNumber($memoNumber);
        if ($normalized === null) {
            return null;
        }

        return Memo::query()
            ->where('memo_number', $normalized)
            ->when($ignoreMemoId !== null, fn ($q) => $q->where('id', '!=', $ignoreMemoId))
            ->first(['id', 'memo_number', 'subject', 'status', 'approved_at', 'created_at']);
    }

    public function findDuplicateByFileHash(?string $fileHash, ?int $ignoreMemoId = null): ?Memo
    {
        if (empty($fileHash)) {
            return null;
        }

        return Memo::query()
            ->where('file_hash', $fileHash)
            ->when($ignoreMemoId !== null, fn ($q) => $q->where('id', '!=', $ignoreMemoId))
            ->first(['id', 'memo_number', 'subject', 'original_filename', 'status', 'created_at']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(Memo $memo, array $data): Memo
    {
        return DB::transaction(function () use ($memo, $data) {
            $normalizedNumber = $this->memoService->normalizeMemoNumber($data['memo_number'] ?? null);

            $memo->update([
                'memo_number' => $normalizedNumber,
                'subject' => isset($data['subject']) && trim((string) $data['subject']) !== '' ? trim((string) $data['subject']) : null,
                'sender' => isset($data['sender']) && trim((string) $data['sender']) !== '' ? trim((string) $data['sender']) : null,
                'recipient' => isset($data['recipient']) && trim((string) $data['recipient']) !== '' ? trim((string) $data['recipient']) : null,
                'memo_date' => ! empty($data['memo_date']) ? $data['memo_date'] : null,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                'status' => MemoStatus::NEEDS_REVIEW,
            ]);

            $this->activityLogger->log(
                ActivityAction::MEMO_UPDATED,
                'Menyimpan draft review untuk ' . ($memo->memo_number ?? ($memo->original_filename ?? "Memo #{$memo->id}")),
                $memo
            );

            return $memo;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function approve(Memo $memo, array $data): Memo
    {
        $normalizedNumber = $this->memoService->normalizeMemoNumber($data['memo_number'] ?? null);

        $duplicate = $this->findDuplicateByMemoNumber($normalizedNumber, $memo->id);
        if ($duplicate !== null) {
            throw ValidationException::withMessages([
                'memo_number' => "Nomor memo {$normalizedNumber} sudah terdaftar di arsip (ID #{$duplicate->id}). Duplikasi arsip tidak diizinkan.",
            ]);
        }

        try {
            return DB::transaction(function () use ($memo, $data, $normalizedNumber) {
                $memo->update([
                    'memo_number' => $normalizedNumber,
                    'subject' => trim((string) $data['subject']),
                    'sender' => trim((string) $data['sender']),
                    'recipient' => trim((string) $data['recipient']),
                    'memo_date' => $data['memo_date'],
                    'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                    'status' => MemoStatus::APPROVED,
                    'error_message' => null,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

                $this->activityLogger->log(
                    ActivityAction::MEMO_APPROVED,
                    "Menyetujui dan mengarsipkan memo {$memo->memo_number} ({$memo->subject})",
                    $memo,
                    [
                        'memo_number' => $memo->memo_number,
                        'memo_date' => $memo->memo_date?->format('Y-m-d'),
                    ]
                );

                return $memo;
            });
        } catch (QueryException $e) {
            // Proteksi tambahan jika terjadi race condition pada UNIQUE(memo_number)
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000') {
                throw ValidationException::withMessages([
                    'memo_number' => "Nomor memo {$normalizedNumber} baru saja diarsipkan oleh pengguna lain.",
                ]);
            }

            throw $e;
        }
    }
}