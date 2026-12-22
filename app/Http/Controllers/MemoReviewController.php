<?php

namespace App\Http\Controllers;

use App\Enums\MemoStatus;
use App\Http\Requests\ApproveMemoRequest;
use App\Http\Requests\SaveMemoDraftRequest;
use App\Models\Memo;
use App\Services\MemoApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemoReviewController extends Controller
{
    public function __construct(
        private readonly MemoApprovalService $approvalService,
    ) {}

    public function show(Memo $memo): View|RedirectResponse
    {
        if ($memo->status === MemoStatus::APPROVED) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('success', 'Memo ini sudah disetujui dan diarsipkan. Gunakan menu Edit Metadata jika perlu melakukan perubahan.');
        }

        $memo->load(['extraction', 'uploader:id,name']);

        $extracted = is_array($memo->extraction?->extracted_data)
            ? $memo->extraction->extracted_data
            : [];

        // Prioritaskan data tersimpan di tabel memos, fallback ke hasil ekstraksi mentah
        // (penting untuk kasus memo_number duplikat yang ditahan agar tidak melanggar UNIQUE constraint)
        $formValues = [
            'memo_number' => $memo->memo_number ?? ($extracted['memo_number'] ?? ''),
            'subject' => $memo->subject ?? ($extracted['subject'] ?? ''),
            'sender' => $memo->sender ?? ($extracted['sender'] ?? ''),
            'recipient' => $memo->recipient ?? ($extracted['recipient'] ?? ''),
            'memo_date' => $memo->memo_date?->format('Y-m-d') ?? ($extracted['memo_date'] ?? ''),
            'notes' => $memo->notes ?? ($extracted['notes'] ?? ''),
        ];

        $duplicateByNumber = $this->approvalService->findDuplicateByMemoNumber(
            $formValues['memo_number'] !== '' ? $formValues['memo_number'] : null,
            $memo->id
        );

        $duplicateByFileHash = $this->approvalService->findDuplicateByFileHash(
            $memo->file_hash,
            $memo->id
        );

        return view('memos.review', [
            'memo' => $memo,
            'extracted' => $extracted,
            'formValues' => $formValues,
            'duplicateByNumber' => $duplicateByNumber,
            'duplicateByFileHash' => $duplicateByFileHash,
        ]);
    }

    public function saveDraft(SaveMemoDraftRequest $request, Memo $memo): RedirectResponse
    {
        if ($memo->status === MemoStatus::APPROVED) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('error', 'Memo yang sudah disetujui tidak dapat dikembalikan ke draft melalui halaman review.');
        }

        $this->approvalService->saveDraft($memo, $request->validated());

        return redirect()
            ->route('memos.review', $memo)
            ->with('success', 'Draft hasil review berhasil disimpan.');
    }

    public function approve(ApproveMemoRequest $request, Memo $memo): RedirectResponse
    {
        if ($memo->status === MemoStatus::APPROVED) {
            return redirect()
                ->route('memos.show', $memo)
                ->with('success', 'Memo ini sudah disetujui sebelumnya.');
        }

        $approvedMemo = $this->approvalService->approve($memo, $request->validated());

        return redirect()
            ->route('memos.show', $approvedMemo)
            ->with('success', "Arsip memo {$approvedMemo->memo_number} berhasil disetujui dan disimpan.");
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $memoNumber = $request->string('memo_number')->toString();
        $ignoreId = $request->filled('ignore_id') ? $request->integer('ignore_id') : null;

        $duplicate = $this->approvalService->findDuplicateByMemoNumber($memoNumber, $ignoreId);

        if ($duplicate === null) {
            return response()->json([
                'exists' => false,
                'memo' => null,
            ]);
        }

        return response()->json([
            'exists' => true,
            'memo' => [
                'id' => $duplicate->id,
                'memo_number' => $duplicate->memo_number,
                'subject' => $duplicate->subject,
                'status_label' => $duplicate->status->label(),
                'url' => route('memos.show', $duplicate),
            ],
        ]);
    }
}